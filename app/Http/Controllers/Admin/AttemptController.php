<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Notifications\StudentNotice;
use Illuminate\Http\Request;

/** Attempts list and manual marking of written answers. */
class AttemptController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $query = ExamAttempt::forStaff($u)->with(['exam', 'user'])->where('status', '!=', 'in_progress');
        if ($s = $request->get('status')) {
            $query->where('status', $s);
        }
        if ($e = $request->get('exam')) {
            $query->where('exam_id', $e);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('attempt_code', 'like', "%$q%")->orWhere('guest_name', 'like', "%$q%")->orWhere('guest_phone', 'like', "%$q%")
                ->orWhereHas('user', fn ($x) => $x->where('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")));
        }
        $attempts = $query->latest('submitted_at')->paginate(30)->withQueryString();
        $exams = Exam::forStaff($u)->orderBy('title')->pluck('title', 'id');
        $pending = ExamAttempt::forStaff($u)->where('status', 'submitted')->count();
        return view('admin.attempts.index', compact('attempts', 'exams', 'pending'));
    }

    public function show(Request $request, ExamAttempt $attempt)
    {
        $this->scope($request, $attempt);
        $attempt->load(['exam.questions', 'user', 'answers']);
        $answers = $attempt->answers->keyBy('question_id');
        return view('admin.attempts.show', compact('attempt', 'answers'));
    }

    public function mark(Request $request, ExamAttempt $attempt)
    {
        $this->scope($request, $attempt);
        $attempt->load('exam.questions');
        $data = $request->validate([
            'marks' => 'array', 'marks.*' => 'nullable|numeric|min:0',
            'feedback' => 'array', 'feedback.*' => 'nullable|string|max:2000',
            'overall_feedback' => 'nullable|string|max:3000',
        ]);
        foreach ($attempt->exam->questions->where('type', 'written') as $q) {
            $max = (float) ($q->pivot->marks ?? $q->marks);
            $answer = $attempt->answers()->firstOrCreate(['question_id' => $q->id]);
            $given = $data['marks'][$q->id] ?? null;
            $answer->marks_awarded = $given === null || $given === '' ? null : min($max, (float) $given);
            $answer->feedback = $data['feedback'][$q->id] ?? null;
            $answer->save();
        }
        $attempt->feedback = $data['overall_feedback'] ?? null;
        $attempt->marked_by = $request->user()->id;
        $attempt->save();
        $attempt->score();
        $attempt->exam->recalculateMerit();

        ActivityLog::record('attempt.mark', $attempt, "Marked {$attempt->attempt_code} ({$attempt->candidateName()}): {$attempt->final_marks}/{$attempt->total_marks}");
        if ($attempt->status === 'marked' && $attempt->user && $attempt->exam->resultsReleased()) {
            $attempt->user->notify(new StudentNotice('Your answer script is marked', "{$attempt->exam->title}: {$attempt->final_marks} / {$attempt->total_marks}", route('exams.result', $attempt->attempt_code), 'success'));
        }
        return back()->with('success', $attempt->status === 'marked' ? 'Marks saved. The attempt is fully marked.' : 'Marks saved. Some written answers still need marks.');
    }

    protected function scope(Request $request, ExamAttempt $attempt): void
    {
        abort_unless(ExamAttempt::forStaff($request->user())->whereKey($attempt->id)->exists(), 403);
    }
}
