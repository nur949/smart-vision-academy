<?php

namespace App\Support;

use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Progress analytics for the student dashboard: accuracy per subject,
 * weak topics, score trend and the latest merit position.
 */
class Analytics
{
    public static function forUser(User $user): array
    {
        $base = DB::table('attempt_answers as a')
            ->join('exam_attempts as t', 't.id', '=', 'a.exam_attempt_id')
            ->join('questions as q', 'q.id', '=', 'a.question_id')
            ->where('t.user_id', $user->id)
            ->where('t.status', '!=', 'in_progress')
            ->where('q.type', 'mcq')
            ->whereNotNull('a.selected_option');

        $subjects = (clone $base)->leftJoin('subjects as s', 's.id', '=', 'q.subject_id')
            ->selectRaw('s.name as name, COUNT(*) as total, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->groupBy('s.name')->orderByDesc('total')->limit(8)->get()
            ->map(fn ($r) => ['name' => $r->name ?: __('General'), 'total' => (int) $r->total, 'correct' => (int) $r->correct, 'pct' => $r->total ? (int) round($r->correct / $r->total * 100) : 0]);

        $weak = (clone $base)->leftJoin('subjects as s', 's.id', '=', 'q.subject_id')
            ->selectRaw('q.topic as topic, s.name as subject, COUNT(*) as total, SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) as correct')
            ->groupBy('q.topic', 's.name')->havingRaw('COUNT(*) >= 3')->get()
            ->map(fn ($r) => ['name' => $r->topic ?: ($r->subject ?: __('General')), 'total' => (int) $r->total, 'pct' => (int) round($r->correct / $r->total * 100)])
            ->filter(fn ($r) => $r['pct'] < 60)->sortBy('pct')->take(5)->values();

        $trend = ExamAttempt::where('user_id', $user->id)->where('status', 'marked')->whereNotNull('submitted_at')
            ->latest('submitted_at')->limit(10)->get(['id', 'exam_id', 'percentage', 'submitted_at'])->reverse()->values();

        $last = ExamAttempt::with('exam:id,title')->where('user_id', $user->id)->where('status', 'marked')->whereNotNull('merit_position')->latest('submitted_at')->first();
        $rank = $last ? [
            'position' => $last->merit_position,
            'of' => ExamAttempt::where('exam_id', $last->exam_id)->where('status', 'marked')->count(),
            'exam' => $last->exam?->title,
        ] : null;

        $answered = (clone $base)->count();
        $correct = (clone $base)->where('a.is_correct', 1)->count();

        return [
            'subjects' => $subjects,
            'weak' => $weak,
            'trend' => $trend,
            'rank' => $rank,
            'answered' => $answered,
            'accuracy' => $answered ? (int) round($correct / $answered * 100) : null,
        ];
    }

    /** Inline SVG polyline points for the score trend (0 to 100 percent). */
    public static function sparkline($trend, int $w = 300, int $h = 80): string
    {
        $n = $trend->count();
        if ($n === 0) {
            return '';
        }
        $pts = [];
        foreach ($trend->values() as $i => $t) {
            $x = $n === 1 ? $w / 2 : round($i * ($w - 12) / ($n - 1) + 6, 1);
            $y = round($h - 6 - (min(100, max(0, (float) $t->percentage)) / 100) * ($h - 12), 1);
            $pts[] = "$x,$y";
        }
        return implode(' ', $pts);
    }
}
