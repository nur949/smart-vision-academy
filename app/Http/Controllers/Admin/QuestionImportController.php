<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\Paper;
use App\Models\QbTag;
use App\Models\Question;
use App\Models\Subject;
use App\Support\Spreadsheet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Bulk question import from Excel (.xlsx) or CSV in two steps: the upload is
 * parsed and checked into a preview (valid rows, errors, likely duplicates),
 * then the admin confirms and the rows are written in one transaction.
 * A repeated question is linked to the existing record instead of stored twice.
 */
class QuestionImportController extends Controller
{
    public const HEADERS = ['type', 'subject', 'topic', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'answer', 'marks', 'explanation', 'difficulty', 'origin', 'model_answer', 'guidance', 'section', 'number', 'fact_date', 'year', 'tags', 'existing_id'];

    private const MAX_ROWS = 2000;

    private const ANSWER_MAP = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4, 'F' => 5, '1' => 0, '2' => 1, '3' => 2, '4' => 3, '5' => 4, '6' => 5, 'ক' => 0, 'খ' => 1, 'গ' => 2, 'ঘ' => 3, 'ঙ' => 4];

    public function form(Request $request)
    {
        $exams = Exam::forStaff($request->user())->orderBy('title')->pluck('title', 'id');
        $subjects = Subject::orderBy('name')->pluck('name', 'id');
        $papers = Paper::orderByDesc('exam_date')->pluck('title', 'id');

        return view('admin.questions.import', compact('exams', 'subjects', 'papers'));
    }

    public function template(Request $request)
    {
        $rows = [
            ['mcq', 'Fundamentals of Nursing', 'Vital signs', 'What is the normal adult pulse rate per minute?', '40-60', '60-100', '100-120', '120-140', '', 'B', '1', 'A normal adult pulse is 60 to 100 beats per minute.', 'easy', 'previous', '', '', 'General', '1', '', '2024', 'Vital signs, Repeated', ''],
            ['mcq', 'Anatomy and Physiology', 'Heart', 'Which chamber of the heart pumps blood to the body?', 'Right atrium', 'Right ventricle', 'Left atrium', 'Left ventricle', '', 'D', '1', 'The left ventricle pumps oxygenated blood into the aorta.', 'medium', 'previous', '', '', 'General', '2', '', '2024', 'Cardiology', ''],
            ['mcq', '', '', 'Already in the bank: link question 12 to this paper as number 3', '', '', '', '', '', '', '', '', '', '', '', '', 'General', '3', '', '', '', '12'],
            ['written', 'Community Health Nursing', 'Primary health care', 'Write five elements of primary health care.', '', '', '', '', '', '', '5', '', 'medium', 'previous', 'Health education, nutrition, safe water, maternal and child health, immunisation.', 'List each element with one line of explanation.', 'Written', '4', '', '2023', '', ''],
            ['mcq', 'General Knowledge', 'Current affairs', 'Who is the current Health Adviser of Bangladesh?', 'Option one', 'Option two', 'Option three', 'Option four', '', 'A', '1', '', 'easy', 'model', '', '', '', '', '2026-10-01', '', 'Current affairs', ''],
        ];

        return Spreadsheet::download('question-import-template', self::HEADERS, $rows, $request->get('format') === 'csv' ? 'csv' : 'xlsx');
    }

    /** Step 1: read and check the file, keep the result for the preview screen. */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt|max:10240',
            'subject_id' => 'nullable|exists:subjects,id',
            'exam_id' => 'nullable|exists:exams,id',
            'paper_id' => 'nullable|exists:papers,id',
        ]);
        $exam = $request->filled('exam_id') ? Exam::forStaff($request->user())->findOrFail($request->input('exam_id')) : null;
        $file = $request->file('file');
        try {
            $rows = Spreadsheet::read($file->getRealPath(), strtolower($file->getClientOriginalExtension()) === 'xlsx' ? 'xlsx' : 'csv');
        } catch (\Throwable) {
            return back()->with('error', 'Could not read the file. Save it as .xlsx or UTF-8 CSV and try again.');
        }
        if (! $rows) {
            return back()->with('error', 'The file has no rows under the header.');
        }
        if (count($rows) > self::MAX_ROWS) {
            return back()->with('error', 'Import at most '.self::MAX_ROWS.' rows per file. Split the file and try again.');
        }

        $token = Str::random(32);
        Cache::put($this->cacheKey($request, $token), [
            'file' => Str::limit($file->getClientOriginalName(), 120),
            'exam_id' => $exam?->id,
            'paper_id' => $request->input('paper_id') ? (int) $request->input('paper_id') : null,
            'rows' => $this->analyse($rows, $request->input('subject_id') ? (int) $request->input('subject_id') : null),
        ], now()->addHours(2));

        return redirect()->route('admin.questions.import.preview', $token);
    }

    public function preview(Request $request, string $token)
    {
        $batch = $this->batch($request, $token);
        if (! $batch) {
            return redirect()->route('admin.questions.import')->with('error', 'This preview has expired. Upload the file again.');
        }
        $rows = collect($batch['rows']);
        $counts = $rows->countBy('status')->all();
        $exam = $batch['exam_id'] ? Exam::find($batch['exam_id']) : null;
        $paper = $batch['paper_id'] ? Paper::find($batch['paper_id']) : null;

        return view('admin.questions.import-preview', compact('batch', 'rows', 'counts', 'exam', 'paper', 'token'));
    }

    public function discard(Request $request, string $token)
    {
        Cache::forget($this->cacheKey($request, $token));

        return redirect()->route('admin.questions.import')->with('success', 'Import cancelled. Nothing was saved.');
    }

    /** Step 2: write the checked rows in one transaction. */
    public function confirm(Request $request, string $token)
    {
        $request->validate(['choice' => 'array', 'choice.*' => 'in:link,new']);
        $batch = $this->batch($request, $token);
        if (! $batch) {
            return redirect()->route('admin.questions.import')->with('error', 'This preview has expired. Upload the file again.');
        }
        $exam = $batch['exam_id'] ? Exam::forStaff($request->user())->find($batch['exam_id']) : null;
        $paper = $batch['paper_id'] ? Paper::find($batch['paper_id']) : null;
        $choices = (array) $request->input('choice', []);
        $created = 0;
        $linked = 0;

        DB::transaction(function () use ($batch, $choices, $exam, $paper, $request, &$created, &$linked) {
            $subjects = [];
            $idByLine = [];
            $placement = [];

            foreach ($batch['rows'] as $i => $row) {
                if ($row['status'] === 'error') {
                    continue;
                }
                $questionId = null;
                if ($row['status'] === 'link') {
                    $questionId = $row['match_id'];
                } elseif ($row['status'] === 'duplicate' && ($choices[$i] ?? 'link') === 'link') {
                    $questionId = $row['match_id'] ?? ($idByLine[$row['file_dup_of']] ?? null);
                }

                if ($questionId) {
                    $linked++;
                } else {
                    $subjectId = $row['subject_id'];
                    if (! $subjectId && $row['new_subject']) {
                        $key = mb_strtolower($row['new_subject']);
                        $subjects[$key] ??= Subject::firstOrCreate(['name' => $row['new_subject']])->id;
                        $subjectId = $subjects[$key];
                    }
                    $questionId = Question::create($row['data'] + [
                        'subject_id' => $subjectId, 'created_by' => $request->user()->id, 'is_active' => true,
                    ])->id;
                    $created++;
                }
                $idByLine[$row['line']] = $questionId;

                if ($row['tags'] !== '') {
                    Question::find($questionId)?->tags()->syncWithoutDetaching(QbTag::idsFor($row['tags']));
                }
                // First row wins when a question repeats in the file.
                $placement[$questionId] ??= ['section' => $row['section'], 'number' => $row['number']];
            }

            // Questions already on the exam or paper keep their current place.
            if ($exam && $placement) {
                $new = array_diff_key($placement, array_flip($exam->questions()->pluck('questions.id')->all()));
                $next = (int) $exam->questions()->max('exam_question.sort_order');
                $exam->questions()->attach(collect($new)->mapWithKeys(fn ($m, $id) => [$id => ['sort_order' => ++$next]])->all());
            }
            if ($paper && $placement) {
                $new = array_diff_key($placement, array_flip(DB::table('paper_question')->where('paper_id', $paper->id)->pluck('question_id')->all()));
                $next = (int) DB::table('paper_question')->where('paper_id', $paper->id)->max('number');
                $paper->questions()->attach(collect($new)->mapWithKeys(fn ($m, $id) => [$id => ['number' => $m['number'] ?? ++$next, 'section' => $m['section']]])->all());
            }
        });

        Cache::forget($this->cacheKey($request, $token));
        $skipped = collect($batch['rows'])->where('status', 'error')->count();
        $target = $exam ? " into {$exam->title}" : ($paper ? " into {$paper->title}" : '');
        ActivityLog::record('questions.import', $exam ?? $paper, "Imported {$created} new and linked {$linked} existing questions{$target}, {$skipped} rows skipped");

        $back = $paper ? route('admin.papers.questions', $paper) : route('admin.questions.import');

        return redirect($back)->with('success', "{$created} questions created, {$linked} linked to existing questions.".($skipped ? " {$skipped} rows with errors were skipped." : ''));
    }

    /**
     * Turn raw rows into preview entries. Status is one of valid, error,
     * duplicate (same normalised text and subject as a bank question or an
     * earlier row) or link (existing_id given).
     */
    private function analyse(array $rows, ?int $defaultSubject): array
    {
        $subjectIds = Subject::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id])->all();
        $out = [];
        $wanted = [];

        foreach ($rows as $i => $r) {
            $out[] = $this->checkRow($r, $i + 2, $subjectIds, $defaultSubject);
            $wanted[] = end($out)['subject_id'];
        }

        $bank = $this->bankIndex(array_unique($wanted));
        $seen = [];
        foreach ($out as $i => $row) {
            if ($row['status'] !== 'valid') {
                continue;
            }
            $subjectKey = $row['subject_id'] ?: 'new:'.mb_strtolower((string) $row['new_subject']);
            $key = $subjectKey.'|'.Question::normaliseText($row['data']['question']);
            if ($row['subject_id'] !== null || ! $row['new_subject']) {
                if ($match = $bank[$key] ?? null) {
                    $out[$i]['status'] = 'duplicate';
                    $out[$i]['match_id'] = $match['id'];
                    $out[$i]['match_text'] = $match['text'];
                    $out[$i]['message'] = 'Same question already in the bank as #'.$match['id'].'.';

                    continue;
                }
            }
            if (isset($seen[$key])) {
                $out[$i]['status'] = 'duplicate';
                $out[$i]['file_dup_of'] = $seen[$key];
                $out[$i]['message'] = 'Repeats row '.$seen[$key].' of this file.';

                continue;
            }
            $seen[$key] = $row['line'];
        }

        return $out;
    }

    private function checkRow(array $r, int $line, array $subjectIds, ?int $defaultSubject): array
    {
        $entry = [
            'line' => $line, 'status' => 'valid', 'message' => null, 'data' => [], 'subject_id' => $defaultSubject,
            'subject_name' => null, 'new_subject' => null, 'tags' => trim((string) ($r['tags'] ?? '')),
            'section' => Str::limit(clean_dashes(trim((string) ($r['section'] ?? ''))), 80, '') ?: null,
            'number' => is_numeric($r['number'] ?? null) ? max(0, min(65000, (int) $r['number'])) : null,
            'match_id' => null, 'match_text' => null, 'file_dup_of' => null, 'excerpt' => Str::limit(trim((string) ($r['question'] ?? '')), 140),
        ];
        $fail = function (string $message) use (&$entry) {
            $entry['status'] = 'error';
            $entry['message'] = $message;

            return $entry;
        };

        if (($existing = trim((string) ($r['existing_id'] ?? ''))) !== '') {
            $question = ctype_digit($existing) ? Question::select('id', 'question')->find((int) $existing) : null;
            if (! $question) {
                return $fail("Existing question #{$existing} was not found.");
            }
            $entry['status'] = 'link';
            $entry['match_id'] = $question->id;
            $entry['match_text'] = Str::limit($question->question, 140);
            $entry['excerpt'] = $entry['match_text'];
            $entry['message'] = 'Links existing question #'.$question->id.'.';

            return $entry;
        }

        $text = clean_dashes(trim((string) ($r['question'] ?? '')));
        if ($text === '') {
            return $fail('Question is empty.');
        }
        if (mb_strlen($text) > 10000) {
            return $fail('Question is longer than 10,000 characters.');
        }

        if (($name = trim((string) ($r['subject'] ?? ''))) !== '') {
            $entry['subject_name'] = clean_dashes($name);
            $entry['subject_id'] = $subjectIds[mb_strtolower($name)] ?? null;
            if (! $entry['subject_id']) {
                $entry['new_subject'] = Str::limit($entry['subject_name'], 150, '');
            }
        }

        $type = strtolower(trim((string) ($r['type'] ?? ''))) === 'written' ? 'written' : 'mcq';
        $options = null;
        $correct = null;
        if ($type === 'mcq') {
            $options = [];
            foreach (['a', 'b', 'c', 'd', 'e', 'f'] as $l) {
                $v = trim((string) ($r['option_'.$l] ?? ''));
                if ($v !== '') {
                    $options[] = clean_dashes($v);
                }
            }
            $correct = self::ANSWER_MAP[mb_strtoupper(trim((string) ($r['answer'] ?? '')))] ?? null;
            if (count($options) < 2) {
                return $fail('An MCQ needs at least two options.');
            }
            if ($correct === null || $correct >= count($options)) {
                return $fail('Answer must be A, B, C or D and match a filled option.');
            }
        }

        $factDate = null;
        if (($rawDate = trim((string) ($r['fact_date'] ?? ''))) !== '') {
            try {
                $factDate = Carbon::parse($rawDate)->toDateString();
            } catch (\Throwable) {
                return $fail("fact_date \"{$rawDate}\" is not a date. Use YYYY-MM-DD.");
            }
        }
        $year = null;
        if (($rawYear = trim((string) ($r['year'] ?? ''))) !== '') {
            if (! ctype_digit($rawYear) || (int) $rawYear < 1950 || (int) $rawYear > (int) date('Y') + 1) {
                return $fail("year \"{$rawYear}\" must be a four digit year.");
            }
            $year = (int) $rawYear;
        }
        if (($rawMarks = trim((string) ($r['marks'] ?? ''))) !== '' && (! is_numeric($rawMarks) || (float) $rawMarks < 0 || (float) $rawMarks > 1000)) {
            return $fail("marks \"{$rawMarks}\" must be a number.");
        }

        $optional = fn (string $key) => ($v = trim((string) ($r[$key] ?? ''))) !== '' ? clean_dashes($v) : null;
        $entry['data'] = [
            'topic' => Str::limit((string) $optional('topic'), 250, '') ?: null,
            'type' => $type, 'question' => $text, 'options' => $options, 'correct_option' => $correct,
            'marks' => $rawMarks !== '' ? (float) $rawMarks : 1,
            'explanation' => $optional('explanation'),
            'model_answer' => $optional('model_answer'),
            'answer_guidance' => $optional('guidance'),
            'origin' => array_key_exists($r['origin'] ?? '', Question::ORIGINS) ? $r['origin'] : 'model',
            'difficulty' => array_key_exists($r['difficulty'] ?? '', Question::DIFFICULTY) ? $r['difficulty'] : 'medium',
            'fact_date' => $factDate, 'year' => $year,
        ];
        $entry['excerpt'] = Str::limit($text, 140);

        return $entry;
    }

    /** Normalised text of bank questions in the given subjects, keyed like analyse(). */
    private function bankIndex(array $subjectIds): array
    {
        $ids = array_values(array_filter($subjectIds));
        $index = [];
        Question::query()->select('id', 'subject_id', 'question')
            ->where(fn ($q) => $q->whereIn('subject_id', $ids ?: [0])->when(in_array(null, $subjectIds, true), fn ($w) => $w->orWhereNull('subject_id')))
            ->lazyById(500)
            ->each(function (Question $q) use (&$index) {
                $key = ($q->subject_id ?: 'new:').'|'.Question::normaliseText($q->question);
                $index[$key] ??= ['id' => $q->id, 'text' => Str::limit($q->question, 140)];
            });

        return $index;
    }

    private function batch(Request $request, string $token): ?array
    {
        return ctype_alnum($token) ? Cache::get($this->cacheKey($request, $token)) : null;
    }

    private function cacheKey(Request $request, string $token): string
    {
        return 'question-import:'.$request->user()->id.':'.$token;
    }
}
