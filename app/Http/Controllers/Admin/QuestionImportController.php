<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\Paper;
use App\Models\Question;
use App\Models\Subject;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Bulk question import from Excel (.xlsx) or CSV.
 * Columns: type, subject, topic, question, option_a..option_f, answer, marks, explanation, difficulty
 */
class QuestionImportController extends Controller
{
    public const HEADERS = ['type', 'subject', 'topic', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'option_e', 'answer', 'marks', 'explanation', 'difficulty', 'origin', 'model_answer', 'guidance', 'section', 'number'];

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
            ['mcq', 'Fundamentals of Nursing', 'Vital signs', 'What is the normal adult pulse rate per minute?', '40-60', '60-100', '100-120', '120-140', '', 'B', '1', 'A normal adult pulse is 60 to 100 beats per minute.', 'easy'],
            ['mcq', 'Anatomy and Physiology', 'Heart', 'Which chamber of the heart pumps blood to the body?', 'Right atrium', 'Right ventricle', 'Left atrium', 'Left ventricle', '', 'D', '1', 'The left ventricle pumps oxygenated blood into the aorta.', 'medium'],
            ['written', 'Community Health Nursing', 'Primary health care', 'Write five elements of primary health care.', '', '', '', '', '', '', '5', '', 'medium'],
        ];

        return Spreadsheet::download('question-import-template', self::HEADERS, $rows, $request->get('format') === 'csv' ? 'csv' : 'xlsx');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,txt|max:10240',
            'subject_id' => 'nullable|exists:subjects,id',
            'exam_id' => 'nullable|exists:exams,id',
            'paper_id' => 'nullable|exists:papers,id',
        ]);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        try {
            $rows = Spreadsheet::read($file->getRealPath(), $ext === 'xlsx' ? 'xlsx' : 'csv');
        } catch (\Throwable $e) {
            return back()->with('error', 'Could not read the file. Save it as .xlsx or UTF-8 CSV and try again.');
        }

        $exam = $request->filled('exam_id') ? Exam::forStaff($request->user())->findOrFail($request->input('exam_id')) : null;
        $subjects = Subject::pluck('id', 'name')->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim($name)) => $id]);
        $created = 0;
        $errors = [];
        $ids = [];

        DB::transaction(function () use ($rows, $request, $subjects, &$created, &$errors, &$ids) {
            foreach ($rows as $i => $r) {
                $line = $i + 2;
                $text = clean_dashes($r['question'] ?? '');
                if ($text === '') {
                    $errors[] = "Row {$line}: question is empty.";

                    continue;
                }
                $type = strtolower($r['type'] ?? 'mcq') === 'written' ? 'written' : 'mcq';
                $subjectId = $request->input('subject_id');
                if (! empty($r['subject'])) {
                    $subjectId = $subjects[mb_strtolower(trim($r['subject']))] ?? $subjectId;
                    if (! isset($subjects[mb_strtolower(trim($r['subject']))])) {
                        $s = Subject::create(['name' => clean_dashes(trim($r['subject']))]);
                        $subjects[mb_strtolower(trim($r['subject']))] = $s->id;
                        $subjectId = $s->id;
                    }
                }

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
                    $ans = strtoupper(trim((string) ($r['answer'] ?? '')));
                    $map = ['A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4, 'F' => 5, '1' => 0, '2' => 1, '3' => 2, '4' => 3, '5' => 4, '6' => 5, 'ক' => 0, 'খ' => 1, 'গ' => 2, 'ঘ' => 3];
                    $correct = $map[$ans] ?? null;
                    if (count($options) < 2) {
                        $errors[] = "Row {$line}: an MCQ needs at least two options.";

                        continue;
                    }
                    if ($correct === null || $correct >= count($options)) {
                        $errors[] = "Row {$line}: answer must be A, B, C or D and match a filled option.";

                        continue;
                    }
                }

                $origin = in_array($r['origin'] ?? '', ['previous', 'reconstructed', 'model'], true) ? $r['origin'] : 'model';
                $q = Question::create([
                    'subject_id' => $subjectId, 'topic' => $r['topic'] ?? null, 'type' => $type, 'question' => $text,
                    'options' => $options, 'correct_option' => $correct,
                    'marks' => is_numeric($r['marks'] ?? null) ? (float) $r['marks'] : 1,
                    'explanation' => ($r['explanation'] ?? '') !== '' ? clean_dashes($r['explanation']) : null,
                    'model_answer' => ($r['model_answer'] ?? '') !== '' ? clean_dashes($r['model_answer']) : null,
                    'answer_guidance' => ($r['guidance'] ?? '') !== '' ? clean_dashes($r['guidance']) : null,
                    'origin' => $origin,
                    'difficulty' => in_array($r['difficulty'] ?? '', ['easy', 'medium', 'hard'], true) ? $r['difficulty'] : 'medium',
                    'created_by' => $request->user()->id, 'is_active' => true,
                ]);
                $ids[$q->id] = ['section' => trim((string) ($r['section'] ?? '')) ?: null, 'number' => is_numeric($r['number'] ?? null) ? (int) $r['number'] : null];
                $created++;
            }
        });

        $qIds = array_keys($ids);
        if ($exam && $qIds) {
            $next = (int) $exam->questions()->max('exam_question.sort_order');
            $exam->questions()->syncWithoutDetaching(collect($qIds)->mapWithKeys(fn ($id) => [$id => ['sort_order' => ++$next]])->all());
        }
        $paper = $request->filled('paper_id') ? Paper::find($request->input('paper_id')) : null;
        if ($paper && $qIds) {
            $next = (int) DB::table('paper_question')->where('paper_id', $paper->id)->max('number');
            $paper->questions()->syncWithoutDetaching(collect($ids)->mapWithKeys(fn ($m, $id) => [$id => ['number' => $m['number'] ?? ++$next, 'section' => $m['section']]])->all());
        }
        ActivityLog::record('questions.import', $exam ?? $paper, "Imported {$created} questions".($exam ? " into {$exam->title}" : ($paper ? " into {$paper->title}" : '')).', '.count($errors).' rows skipped');

        return back()->with($created ? 'success' : 'error', "{$created} questions imported.".($errors ? ' '.count($errors).' rows were skipped.' : ''))
            ->with('import_errors', array_slice($errors, 0, 50));
    }
}
