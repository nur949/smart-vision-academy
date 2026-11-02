<?php

namespace App\Services;

use App\Models\ExamAttempt;
use Illuminate\Support\Collection;

/** Post-exam report: accuracy, time, subject and topic breakdown, percentile and progress. */
class AttemptAnalytics
{
    public static function build(ExamAttempt $attempt): array
    {
        $attempt->loadMissing(['exam.questions.subject:id,name,name_bn', 'answers']);
        $exam = $attempt->exam;
        $answers = $attempt->answers->keyBy('question_id');
        $byId = $exam->questions->keyBy('id');
        $times = self::timePerQuestion($attempt);

        $rows = collect($attempt->question_order ?? $exam->questions->pluck('id')->all())->map(function ($id, $i) use ($byId, $answers, $times) {
            $q = $byId->get($id);
            if (! $q) {
                return null;
            }
            $a = $answers->get($id);
            $answered = $q->type === 'mcq' ? $a && $a->selected_option !== null : $a && (trim((string) $a->answer_text) !== '' || $a->answer_file);

            return [
                'n' => $i + 1, 'question' => $q, 'subject_id' => (int) $q->subject_id,
                'subject' => $q->subject ? (is_bn() && $q->subject->name_bn ? $q->subject->name_bn : $q->subject->name) : __('General'),
                'topic' => trim((string) $q->topic) ?: null,
                'answered' => $answered, 'correct' => $answered && $q->type === 'mcq' ? (bool) $a->is_correct : null,
                'marks' => $a ? (float) $a->marks_awarded : 0.0, 'seconds' => $times[$id] ?? null,
            ];
        })->filter()->values();

        $mcq = $rows->filter(fn ($r) => $r['question']->type === 'mcq');
        $attempted = $mcq->where('answered', true)->count();

        return [
            'rows' => $rows,
            'accuracy' => $attempted ? round($mcq->where('correct', true)->count() / $attempted * 100, 1) : 0.0,
            'avg_seconds' => $attempted ? (int) round(((int) $attempt->duration_seconds) / max(1, $rows->where('answered', true)->count())) : null,
            'subjects' => self::group($mcq, fn ($r) => $r['subject_id'], fn ($r) => $r['subject']),
            'topics' => self::group($mcq->filter(fn ($r) => $r['topic']), fn ($r) => $r['subject_id'].'|'.$r['topic'], fn ($r) => $r['topic'], true),
            'percentile' => self::percentile($attempt),
            'history' => self::history($attempt),
        ];
    }

    protected static function group(Collection $rows, callable $key, callable $label, bool $withSubject = false): Collection
    {
        return $rows->groupBy($key)->map(function ($g) use ($label, $withSubject) {
            $total = $g->count();
            $correct = $g->where('correct', true)->count();
            $wrong = $g->where('correct', false)->count();

            return [
                'label' => $label($g->first()), 'subject_id' => $g->first()['subject_id'], 'subject' => $withSubject ? $g->first()['subject'] : null,
                'topic' => $g->first()['topic'], 'total' => $total, 'correct' => $correct, 'wrong' => $wrong, 'skipped' => $total - $correct - $wrong,
                'accuracy' => $total ? (int) round($correct / $total * 100) : 0,
            ];
        })->sortBy('accuracy')->values();
    }

    /**
     * Seconds per question from autosave timestamps: the gap since the previous saved
     * answer. Answers written in one go at submit time have no usable gap and stay null.
     */
    protected static function timePerQuestion(ExamAttempt $attempt): array
    {
        $prev = $attempt->started_at;
        $cutoff = $attempt->submitted_at?->copy()->subSeconds(3);
        $out = [];
        foreach ($attempt->answers->sortBy('created_at') as $a) {
            if (! $prev || ! $a->created_at || ($cutoff && $a->created_at->gt($cutoff))) {
                continue;
            }
            $out[$a->question_id] = max(1, (int) $prev->diffInSeconds($a->created_at));
            $prev = $a->created_at;
        }

        return $out;
    }

    /** Share of other ranked candidates this attempt scored above. */
    protected static function percentile(ExamAttempt $attempt): ?array
    {
        return cache()->remember('exampro.pct.'.$attempt->id.'.'.$attempt->updated_at?->timestamp, now()->addMinutes(10), function () use ($attempt) {
            $ranked = ExamAttempt::where('exam_id', $attempt->exam_id)->where('status', 'marked')->whereNotNull('merit_position');
            $count = (clone $ranked)->count();
            if ($count < 2) {
                return null;
            }
            $below = (clone $ranked)->where('final_marks', '<', $attempt->final_marks)->count();

            return ['value' => (int) round($below / ($count - 1) * 100), 'candidates' => $count, 'top' => (float) (clone $ranked)->max('final_marks'), 'avg' => round((float) (clone $ranked)->avg('final_marks'), 2)];
        });
    }

    protected static function history(ExamAttempt $attempt): Collection
    {
        return ExamAttempt::where('user_id', $attempt->user_id)->where('status', 'marked')
            ->whereHas('exam', fn ($q) => $q->where('category', $attempt->exam->category)->where('is_practice', false))
            ->with('exam:id,title,result_mode,result_published_at')->latest('submitted_at')->limit(8)
            ->get(['id', 'exam_id', 'percentage', 'final_marks', 'total_marks', 'submitted_at', 'status'])
            ->filter(fn ($a) => $a->exam?->resultsReleased())->reverse()->values();
    }
}
