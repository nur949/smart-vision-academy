<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AttemptAnswer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Subject;
use App\Services\ExamRunner;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function index(Request $request)
    {
        $query = Exam::listed()->whereIn('access', ['public', 'login', 'course'])->withCardTotals()->having('questions_count', '>', 0);
        if ($a = $request->get('access')) {
            $query->where('access', $a);
        }
        if ($s = $request->get('subject')) {
            $query->where('subject_id', (int) $s);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where('title', 'like', "%$q%");
        }
        $exams = $query->orderByDesc('is_featured')->orderByRaw('starts_at IS NULL')->latest()->paginate(12)->withQueryString();
        $subjects = Subject::whereIn('id', Exam::listed()->whereNotNull('subject_id')->pluck('subject_id'))->orderBy('name')->pluck('name', 'id');
        $published = Exam::where('is_active', true)->whereIn('access', ['public', 'login'])->whereNotNull('result_published_at')->latest('result_published_at')->limit(5)->get();
        $hub = ! $request->hasAny(['access', 'subject', 'q', 'page']);
        $rows = [];
        if ($hub) {
            foreach (['public' => 'Free Model Tests', 'login' => 'Member Tests', 'course' => 'Course Exams'] as $access => $label) {
                $items = Exam::listed()->where('access', $access)->withCardTotals()->having('questions_count', '>', 0)->orderByDesc('is_featured')->latest()->limit(8)->get();
                if ($items->isNotEmpty()) {
                    $rows[$access] = [$label, $items];
                }
            }
        }
        return view('site.exams.index', compact('exams', 'subjects', 'published', 'hub', 'rows'));
    }

    public function show(Request $request, string $slug)
    {
        $exam = Exam::where('slug', $slug)->where('is_active', true)->with(['course', 'subject'])->withCount('questions')->firstOrFail();
        $user = $request->user();
        $error = $exam->accessError($user);
        $attempts = $user ? $exam->attempts()->where('user_id', $user->id)->latest()->get() : $this->sessionAttempts($exam);
        $open = $attempts->first(fn ($a) => $a->isOpen());
        $left = max(0, $exam->max_attempts - $attempts->where('status', '!=', 'in_progress')->count());
        $total = $exam->questions()->get()->sum(fn ($q) => (float) ($q->pivot->marks ?? $q->marks));
        return view('site.exams.show', compact('exam', 'error', 'attempts', 'open', 'left', 'total'));
    }

    public function start(Request $request, string $slug)
    {
        $exam = Exam::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $user = $request->user();
        if ($exam->accessError($user) === 'login') {
            return redirect()->guest(route('login'))->with('status', __('Please log in to take this exam.'));
        }

        $guest = [];
        if (! $user) {
            $phoneRequired = (string) setting('exam_guest_phone_required', '1') === '1' && $exam->collect_guest_info;
            $data = $request->validate([
                'guest_name' => [$exam->collect_guest_info ? 'required' : 'nullable', 'string', 'max:120'],
                'guest_phone' => [$phoneRequired ? 'required' : 'nullable', 'string', 'max:20'],
                'guest_email' => 'nullable|email|max:190',
            ]);
            $phone = ! empty($data['guest_phone']) ? bd_phone($data['guest_phone']) : null;
            if (! empty($data['guest_phone']) && ! $phone) {
                return back()->withInput()->withErrors(['guest_phone' => __('Enter a valid Bangladeshi mobile number.')]);
            }
            $guest = ['guest_name' => ! empty($data['guest_name']) ? clean_dashes($data['guest_name']) : 'Guest', 'guest_phone' => $phone, 'guest_email' => $data['guest_email'] ?? null];
        }

        try {
            $attempt = ExamRunner::start($exam, $user, $guest, $request->ip());
        } catch (ValidationException $e) {
            return back()->withInput()->with('error', collect($e->errors())->flatten()->first());
        }
        $this->remember($attempt);
        return redirect()->route('exams.take', $attempt->token);
    }

    public function take(Request $request, string $token)
    {
        $attempt = $this->attempt($request, $token);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('exams.result', $attempt->attempt_code);
        }
        if ($attempt->secondsLeft() <= 0) {
            $attempt->forceFill(['submit_reason' => 'time'])->save();
            ExamRunner::finish($attempt);
            return redirect()->route('exams.result', $attempt->attempt_code)->with('status', __('Time was up. Your answers were submitted automatically.'))->with('just_submitted', true);
        }
        $exam = $attempt->exam()->with('questions')->first();
        $byId = $exam->questions->keyBy('id');
        $questions = collect($attempt->question_order)->map(fn ($id) => $byId->get($id))->filter()->values();
        $answers = $attempt->answers()->get()->keyBy('question_id');
        return view('site.exams.take', compact('attempt', 'exam', 'questions', 'answers'));
    }

    /** Autosave one answer (JSON). */
    public function answer(Request $request, string $token)
    {
        $attempt = $this->attempt($request, $token);
        $data = $request->validate(['question_id' => 'required|integer', 'option' => 'nullable|integer|min:0|max:9', 'text' => 'nullable|string|max:20000']);
        $vals = [];
        if ($request->exists('option')) {
            $vals['selected_option'] = $request->input('option') === null || $request->input('option') === '' ? null : (int) $request->input('option');
        }
        if ($request->exists('text')) {
            $vals['answer_text'] = clean_dashes((string) $request->input('text'));
        }
        if (! ExamRunner::save($attempt, (int) $data['question_id'], $vals)) {
            return response()->json(['message' => __('Time is over.'), 'closed' => true], 409);
        }
        $out = ['saved' => true, 'left' => $attempt->secondsLeft()];
        if ($attempt->exam->instantFeedback() && isset($vals['selected_option'])) {
            $q = $attempt->exam->questions()->where('questions.id', (int) $data['question_id'])->first();
            if ($q) {
                $out['correct'] = (int) $q->correct_option;
                $out['is_correct'] = (int) $vals['selected_option'] === (int) $q->correct_option;
                $out['explanation'] = (string) $q->explanation;
            }
        }
        return response()->json($out);
    }

    /** The student left the exam tab. Auto-submits once the exam's limit is reached. */
    public function tabSwitch(Request $request, string $token)
    {
        $attempt = $this->attempt($request, $token);
        if ($attempt->status !== 'in_progress') {
            return response()->json(['closed' => true, 'url' => route('exams.result', $attempt->attempt_code)]);
        }
        $limit = (int) $attempt->exam->tab_switch_limit;
        $attempt->increment('tab_switches');
        \Illuminate\Support\Facades\DB::table('tab_switch_logs')->insert(['exam_attempt_id' => $attempt->id, 'left_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $count = (int) $attempt->tab_switches;
        if ($limit > 0 && $count >= $limit) {
            $attempt->forceFill(['submit_reason' => 'tab_switch'])->save();
            ExamRunner::finish($attempt);
            session()->flash('just_submitted', true);
            session()->flash('status', __('The exam was submitted because you left the exam screen :n times.', ['n' => num($count)]));
            return response()->json(['closed' => true, 'count' => $count, 'limit' => $limit, 'url' => route('exams.result', $attempt->attempt_code)]);
        }
        return response()->json(['closed' => false, 'count' => $count, 'limit' => $limit]);
    }

    public function submit(Request $request, string $token)
    {
        $attempt = $this->attempt($request, $token);
        if ($attempt->status !== 'in_progress') {
            return redirect()->route('exams.result', $attempt->attempt_code);
        }
        $request->validate([
            'opt' => 'array', 'opt.*' => 'nullable|integer|min:0|max:9',
            'txt' => 'array', 'txt.*' => 'nullable|string|max:20000',
            'file' => 'array', 'file.*' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:8192',
        ]);
        if (! $attempt->deadline_at->copy()->addSeconds(30)->isPast()) {
            DB::transaction(function () use ($request, $attempt) {
                foreach ($attempt->question_order as $qid) {
                    $vals = [];
                    if ($request->has("opt.$qid")) {
                        $vals['selected_option'] = $request->input("opt.$qid") === null ? null : (int) $request->input("opt.$qid");
                    }
                    if ($request->filled("txt.$qid")) {
                        $vals['answer_text'] = clean_dashes($request->input("txt.$qid"));
                    }
                    if ($attempt->exam->allow_written_upload && $request->hasFile("file.$qid")) {
                        $vals['answer_file'] = Uploader::store($request->file("file.$qid"), 'answers', true);
                    }
                    if ($vals) {
                        AttemptAnswer::updateOrCreate(['exam_attempt_id' => $attempt->id, 'question_id' => $qid], $vals);
                    }
                }
            });
        }
        $attempt->forceFill(['submit_reason' => $request->input('reason') === 'time' ? 'time' : 'manual'])->save();
        ExamRunner::finish($attempt);
        return redirect()->route('exams.result', $attempt->attempt_code)->with('just_submitted', true);
    }

    public function result(Request $request, string $code)
    {
        $attempt = ExamAttempt::where('attempt_code', strtoupper($code))->with(['exam.questions', 'answers', 'user'])->firstOrFail();
        $this->authorizeView($request, $attempt);
        if ($attempt->status === 'in_progress') {
            return redirect()->route('exams.take', $attempt->token);
        }
        $exam = $attempt->exam;
        $visible = $attempt->resultVisible();
        $showExplain = $exam->show_explanation === 'after_submit' || ($exam->show_explanation === 'after_result' && $visible);
        $answers = $attempt->answers->keyBy('question_id');
        $byId = $exam->questions->keyBy('id');
        $questions = collect($attempt->question_order)->map(fn ($id) => $byId->get($id))->filter()->values();
        $candidates = $exam->attempts()->whereNotNull('merit_position')->count();
        $popup = (bool) session('just_submitted');
        return view('site.exams.result', compact('attempt', 'exam', 'visible', 'showExplain', 'answers', 'questions', 'candidates', 'popup'));
    }

    public function lookup(Request $request)
    {
        if ($request->filled('code')) {
            $attempt = ExamAttempt::where('attempt_code', strtoupper(trim((string) $request->get('code'))))->first();
            $phone = bd_phone($request->get('phone'));
            if ($attempt && $phone && $attempt->candidatePhone() === $phone) {
                $this->remember($attempt);
                return redirect()->route('exams.result', $attempt->attempt_code);
            }
            return redirect()->route('exams.lookup')->withInput($request->only('code', 'phone'))->with('error', __('No result found for that Attempt ID and mobile number.'));
        }
        return view('site.exams.lookup');
    }

    public function merit(Request $request, string $slug)
    {
        $exam = Exam::where('slug', $slug)->where('is_active', true)->firstOrFail();
        abort_unless($exam->resultsReleased(), 404);

        // Combined leaderboard across all branches; branch is an optional filter that
        // narrows the view while keeping each candidate's position in the full ranking.
        $all = $exam->attempts()->with('user.branch')->whereNotNull('merit_position')->where('status', 'marked')->orderBy('merit_position')->limit(1000)->get();
        $branches = \App\Models\Branch::active()->whereIn('id', $all->pluck('user.branch_id')->filter()->unique())->ordered()->get();
        $branchId = $request->integer('branch') ?: null;
        $rows = $branchId ? $all->filter(fn ($r) => $r->user?->branch_id === $branchId)->values() : $all;

        $stats = ['count' => $rows->count(), 'top' => $rows->max('final_marks'), 'avg' => $rows->count() ? round($rows->avg('final_marks'), 2) : 0, 'total' => $all->first()?->total_marks];
        $mine = collect(session('attempt_codes', []))->merge($request->user() ? $exam->attempts()->where('user_id', $request->user()->id)->pluck('attempt_code') : [])->all();
        return view('site.exams.merit', compact('exam', 'rows', 'mine', 'stats', 'branches', 'branchId'));
    }

    /* ---------------- helpers ---------------- */

    protected function attempt(Request $request, string $token): ExamAttempt
    {
        $attempt = ExamAttempt::where('token', $token)->with('exam')->firstOrFail();
        $owns = $attempt->user_id ? $attempt->user_id === $request->user()?->id : in_array($attempt->attempt_code, session('attempt_codes', []), true);
        abort_unless($owns, 403, 'This exam session belongs to someone else.');
        return $attempt;
    }

    protected function authorizeView(Request $request, ExamAttempt $attempt): void
    {
        $u = $request->user();
        $ok = ($attempt->user_id && $u && ($attempt->user_id === $u->id || $u->hasPermission('exams')))
            || in_array($attempt->attempt_code, session('attempt_codes', []), true);
        abort_unless($ok, 403, 'Use "Find result" with your Attempt ID and mobile number.');
    }

    protected function remember(ExamAttempt $a): void
    {
        session(['attempt_codes' => array_values(array_unique(array_merge(session('attempt_codes', []), [$a->attempt_code])))]);
    }

    protected function sessionAttempts(Exam $exam)
    {
        $codes = session('attempt_codes', []);
        return $codes ? $exam->attempts()->whereIn('attempt_code', $codes)->latest()->get() : collect();
    }
}
