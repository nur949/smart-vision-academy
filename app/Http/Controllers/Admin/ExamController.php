<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\StudentNotice;
use App\Support\Numbering;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $query = Exam::forStaff($u)->where('is_practice', $request->get('access') === 'practice')->withCount(['questions', 'attempts'])->with('course');
        if ($q = trim((string) $request->get('q'))) {
            $query->where('title', 'like', "%$q%");
        }
        if (($a = $request->get('access')) && $a !== 'practice') {
            $query->where('access', $a);
        }
        if ($format = $request->get('export')) {
            ActivityLog::record('export', null, 'Exported exam list');
            $rows = $query->latest()->get()->map(fn ($x) => [$x->title, Exam::TYPES[$x->type], Exam::ACCESS[$x->access], $x->course?->title, $x->questions_count, $x->duration_minutes, (float) $x->negative_mark, $x->pass_mark, dhaka_time($x->starts_at), dhaka_time($x->ends_at), $x->attempts_count, $x->statusLabel(), $x->result_published_at ? dhaka_time($x->result_published_at) : '']);

            return Spreadsheet::download('exams-'.now()->format('Y-m-d'), ['Exam', 'Type', 'Access', 'Course', 'Questions', 'Minutes', 'Negative', 'Pass mark', 'Opens', 'Closes', 'Attempts', 'Status', 'Results published'], $rows, $format === 'xlsx' ? 'xlsx' : 'csv');
        }
        $exams = $query->latest()->paginate(25)->withQueryString();

        return view('admin.exams.index', compact('exams'));
    }

    public function create(Request $request)
    {
        $exam = new Exam(['type' => 'mcq', 'category' => 'model_test', 'access' => 'public', 'duration_minutes' => 30, 'max_attempts' => 1, 'negative_mark' => 0.25, 'show_explanation' => 'after_result', 'result_mode' => 'instant', 'is_active' => true, 'collect_guest_info' => true]);
        $exam->course_id = $request->get('course_id');

        return view('admin.exams.form', $this->formData($request, $exam));
    }

    public function store(Request $request)
    {
        $exam = new Exam;
        $this->save($request, $exam);
        ActivityLog::record('exam.create', $exam, 'Created exam '.$exam->title);

        return redirect()->route('admin.exams.questions', $exam)->with('success', 'Exam created. Now add questions.');
    }

    public function edit(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);

        return view('admin.exams.form', $this->formData($request, $exam));
    }

    public function update(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        $this->save($request, $exam);
        ActivityLog::record('exam.update', $exam, 'Updated exam settings for '.$exam->title);

        return back()->with('success', 'Exam saved.');
    }

    public function destroy(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        ActivityLog::record('exam.delete', $exam, 'Deleted exam '.$exam->title.' with '.$exam->attempts()->count().' attempts');
        $exam->delete();

        return redirect()->route('admin.exams.index')->with('success', 'Exam deleted.');
    }

    protected function formData(Request $request, Exam $exam): array
    {
        $u = $request->user();

        return [
            'exam' => $exam,
            'courses' => Course::forStaff($u)->orderBy('title')->pluck('title', 'id'),
            'batches' => Batch::forStaff($u)->with('course')->get()->mapWithKeys(fn ($b) => [$b->id => $b->label]),
            'subjects' => Subject::orderBy('name')->pluck('name', 'id'),
        ];
    }

    protected function save(Request $request, Exam $exam): void
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:200|regex:/^[a-z0-9\-]*$/',
            'type' => ['required', Rule::in(array_keys(Exam::TYPES))],
            'category' => ['nullable', Rule::in(array_keys(Exam::CATEGORIES))],
            'access' => ['required', Rule::in(array_keys(Exam::ACCESS))],
            'kind' => ['nullable', Rule::in(array_keys(Exam::KINDS))],
            'tier' => ['nullable', Rule::in(array_keys(Exam::TIERS))],
            'course_id' => 'nullable|required_if:access,course|exists:courses,id',
            'batch_id' => 'nullable|exists:batches,id',
            'subject_id' => 'nullable|exists:subjects,id',
            'description' => 'nullable|string|max:5000',
            'instructions' => 'nullable|string|max:5000',
            'duration_minutes' => 'required|integer|min:1|max:600',
            'pass_mark' => 'nullable|numeric|min:0',
            'negative_mark' => 'nullable|numeric|min:0|max:10',
            'tab_switch_limit' => 'nullable|integer|min:0|max:20',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
            'max_attempts' => 'required|integer|min:1|max:100',
            'show_explanation' => ['required', Rule::in(array_keys(Exam::EXPLANATION))],
            'result_mode' => ['required', Rule::in(array_keys(Exam::RESULT_MODES))],
            'meta_title' => 'nullable|string|max:200',
            'meta_description' => 'nullable|string|max:500',
        ]);
        if ($u = $request->user()) {
            if ($u->isScopedInstructor() && ! empty($data['course_id']) && ! Course::forStaff($u)->whereKey($data['course_id'])->exists()) {
                abort(403, 'You can only create exams for your own courses.');
            }
        }
        foreach (['description', 'instructions', 'title'] as $k) {
            if (isset($data[$k])) {
                $data[$k] = clean_dashes($data[$k]);
            }
        }
        $data['negative_mark'] = $data['negative_mark'] ?? 0;
        $data['kind'] = $data['kind'] ?? 'standard';
        $data['tier'] = $data['tier'] ?? 'free';
        // Paid tests always need an account so access can be checked.
        if ($data['tier'] === 'paid' && $data['access'] === 'public') {
            $data['access'] = 'login';
        }
        $data['tab_switch_limit'] = (int) ($data['tab_switch_limit'] ?? 3);
        foreach (['shuffle_questions', 'shuffle_options', 'allow_written_upload', 'collect_guest_info', 'is_featured', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        $slug = Str::slug($data['slug'] ?: $data['title']) ?: ($exam->slug ?: Str::lower(Str::random(8)));
        $base = $slug;
        $i = 2;
        while (Exam::where('slug', $slug)->when($exam->exists, fn ($q) => $q->where('id', '!=', $exam->id))->exists()) {
            $slug = $base.'-'.$i++;
        }
        $data['slug'] = $slug;
        if (! $exam->exists) {
            $data['created_by'] = $request->user()->id;
        }
        $exam->fill($data)->save();
    }

    /* ---------------- Questions on an exam ---------------- */

    public function questions(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        $exam->load('questions.subject');
        $attachedIds = $exam->questions->pluck('id');

        $bank = Question::with('subject')->where('is_active', true)->whereNotIn('id', $attachedIds)
            ->when($exam->type === 'mcq', fn ($q) => $q->where('type', 'mcq'))
            ->when($exam->type === 'written', fn ($q) => $q->where('type', 'written'))
            ->when($request->get('subject'), fn ($q, $s) => $q->where('subject_id', $s))
            ->when($request->get('topic'), fn ($q, $t) => $q->where('topic', 'like', "%$t%"))
            ->when($request->get('q'), fn ($q, $s) => $q->where('question', 'like', "%$s%"))
            ->latest()->paginate(30)->withQueryString();

        $subjects = Subject::orderBy('name')->pluck('name', 'id');

        return view('admin.exams.questions', compact('exam', 'bank', 'subjects'));
    }

    public function attach(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        $next = (int) $exam->questions()->max('exam_question.sort_order');

        if ($request->filled('random_count')) {
            $request->validate(['random_count' => 'integer|min:1|max:200', 'random_subject' => 'nullable|exists:subjects,id']);
            $ids = Question::where('is_active', true)->whereNotIn('id', $exam->questions()->pluck('questions.id'))
                ->when($exam->type !== 'mixed', fn ($q) => $q->where('type', $exam->type === 'written' ? 'written' : 'mcq'))
                ->when($request->get('random_subject'), fn ($q, $s) => $q->where('subject_id', $s))
                ->inRandomOrder()->limit((int) $request->get('random_count'))->pluck('id');
        } else {
            $ids = collect((array) $request->input('question_ids', []))->map(fn ($i) => (int) $i)->filter();
        }
        $attach = [];
        foreach ($ids as $id) {
            $attach[$id] = ['sort_order' => ++$next];
        }
        $exam->questions()->syncWithoutDetaching($attach);
        ActivityLog::record('exam.questions', $exam, 'Added '.count($attach).' questions to '.$exam->title);

        return back()->with('success', count($attach).' questions added.');
    }

    public function updateQuestions(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        foreach ((array) $request->input('rows', []) as $qid => $row) {
            $exam->questions()->updateExistingPivot((int) $qid, [
                'sort_order' => (int) ($row['sort'] ?? 0),
                'marks' => ($row['marks'] ?? '') === '' ? null : (float) $row['marks'],
            ]);
        }
        if ($remove = $request->input('remove')) {
            $exam->questions()->detach((int) $remove);
            ActivityLog::record('exam.questions', $exam, 'Removed a question from '.$exam->title);

            return back()->with('success', 'Question removed.');
        }

        return back()->with('success', 'Order and marks saved.');
    }

    /* ---------------- Results and merit ---------------- */

    public function results(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        if ($request->boolean('recalc')) {
            $exam->recalculateMerit();
            ActivityLog::record('exam.merit', $exam, 'Recalculated merit for '.$exam->title);

            return redirect()->route('admin.exams.results', $exam)->with('success', 'Merit recalculated: final marks, then fewer wrong answers, then shorter time.');
        }
        $attempts = $exam->attempts()->with('user')->whereIn('status', ['submitted', 'marked'])
            ->when($request->get('batch'), fn ($q, $b) => $q->whereHas('user.enrollments', fn ($e) => $e->where('batch_id', $b)->where('course_id', $exam->course_id)))
            ->orderByRaw('merit_position IS NULL')->orderBy('merit_position')->orderByDesc('final_marks')->get();

        if ($format = $request->get('export')) {
            ActivityLog::record('export', $exam, 'Exported merit list of '.$exam->title);
            $rows = $attempts->map(fn ($a) => [$a->merit_position, $a->attempt_code, $a->candidateName(), $a->candidatePhone(), $a->attempted, $a->correct, $a->wrong, $a->unanswered, $a->gross_marks, $a->negative_marks, $a->written_marks, $a->final_marks, $a->total_marks, $a->percentage, $a->passed === null ? '' : ($a->passed ? 'Pass' : 'Fail'), $a->durationLabel(), dhaka_time($a->submitted_at)]);

            return Spreadsheet::download(Str::slug($exam->title).'-merit', ['Merit', 'Attempt ID', 'Candidate', 'Mobile', 'Attempted', 'Correct', 'Wrong', 'Unanswered', 'Gross', 'Negative', 'Written', 'Final', 'Total', 'Percent', 'Result', 'Time', 'Submitted'], $rows, $format === 'xlsx' ? 'xlsx' : 'csv');
        }

        $stats = [
            'count' => $attempts->count(),
            'avg' => round((float) $attempts->avg('final_marks'), 2),
            'top' => (float) $attempts->max('final_marks'),
            'pending' => $attempts->where('status', 'submitted')->count(),
            'pass' => $attempts->where('passed', true)->count(),
        ];
        $batches = $exam->course ? $exam->course->batches()->pluck('name', 'id') : collect();

        return view('admin.exams.results', compact('exam', 'attempts', 'stats', 'batches'));
    }

    /** Import paper-exam marks (CSV/XLSX: mobile, name, marks) into the combined leaderboard. */
    public function paperImport(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx|max:5120']);
        $file = $request->file('file');
        $rows = Spreadsheet::read($file->getRealPath(), $file->getClientOriginalExtension());
        $total = $exam->totalMarks();
        $added = 0;
        $skipped = 0;
        foreach ($rows as $r) {
            // Read already drops the header and keys rows by column name; take columns by position (mobile, name, marks).
            $vals = array_values((array) $r);
            $phone = bd_phone($vals[0] ?? '');
            $name = trim((string) ($vals[1] ?? ''));
            $marks = isset($vals[2]) && is_numeric($vals[2]) ? (float) $vals[2] : null;
            if (! $phone || $marks === null) {
                $skipped++;

                continue;
            }
            $user = User::students()->where('phone', $phone)->first();
            if (! $user && $name === '') {
                $skipped++;

                continue;
            }
            ExamAttempt::updateOrCreate(
                ['exam_id' => $exam->id, 'is_paper' => true, 'user_id' => $user?->id, 'guest_phone' => $user ? null : $phone],
                [
                    'attempt_code' => Numbering::attempt(), 'token' => Str::random(48), 'status' => 'marked',
                    'guest_name' => $user ? null : $name, 'final_marks' => $marks, 'gross_marks' => $marks, 'written_marks' => 0, 'negative_marks' => 0,
                    'total_marks' => $total, 'percentage' => $total > 0 ? round($marks / $total * 100, 2) : 0,
                    'passed' => $exam->pass_mark ? $marks >= (float) $exam->pass_mark : null,
                    'correct' => 0, 'wrong' => 0, 'unanswered' => 0, 'attempted' => 0, 'submitted_at' => now(), 'duration_seconds' => null,
                ]
            );
            $added++;
        }
        $exam->recalculateMerit();
        ActivityLog::record('exam.paper', $exam, "Imported {$added} paper marks into {$exam->title}");

        return back()->with('success', "Imported {$added} paper marks ({$skipped} skipped). Merit recalculated.");
    }

    public function publish(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        if ($request->input('publish') === '1') {
            $pending = $exam->attempts()->where('status', 'submitted')->count();
            if ($pending && ! $request->boolean('force')) {
                return back()->with('error', $pending.' written attempts still need marks. Mark them first, or publish anyway from the confirmation.');
            }
            $exam->recalculateMerit();
            $exam->forceFill(['result_published_at' => now()])->save();
            ActivityLog::record('exam.publish', $exam, 'Published results and merit list of '.$exam->title);
            $exam->attempts()->with('user')->whereNotNull('user_id')->where('status', 'marked')->get()->each(function ($a) use ($exam) {
                $a->user?->notify(new StudentNotice('Result published', "Your result for {$exam->title} is out: {$a->final_marks} / {$a->total_marks}".($a->merit_position ? ", merit position {$a->merit_position}" : '').'.', route('exams.result', $a->attempt_code), 'success'));
            });

            return back()->with('success', 'Results published. Students have been notified.');
        }
        $exam->forceFill(['result_published_at' => null])->save();
        ActivityLog::record('exam.unpublish', $exam, 'Withdrew results of '.$exam->title);

        return back()->with('success', 'Results hidden from students.');
    }

    public function merit(Request $request, Exam $exam)
    {
        $this->scope($request, $exam);
        foreach ((array) $request->input('merit', []) as $attemptId => $pos) {
            $exam->attempts()->whereKey((int) $attemptId)->update(['merit_position' => $pos === '' ? null : (int) $pos]);
        }
        ActivityLog::record('exam.merit', $exam, 'Manually reviewed merit positions for '.$exam->title);

        return back()->with('success', 'Merit positions saved.');
    }

    protected function scope(Request $request, Exam $exam): void
    {
        abort_unless(Exam::forStaff($request->user())->whereKey($exam->id)->exists(), 403);
    }
}
