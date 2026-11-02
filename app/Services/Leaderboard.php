<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Weekly leaderboard from marked, published exam attempts. Weeks run Saturday to
 * Friday (Dhaka). Each student's best attempt per exam counts once; students rank by
 * average score, then shorter total time, then more tests taken.
 */
class Leaderboard
{
    public static function weekStart(?Carbon $at = null): Carbon
    {
        return ($at ?? now('Asia/Dhaka'))->copy()->tz('Asia/Dhaka')->startOfWeek(Carbon::SATURDAY)->startOfDay();
    }

    /** Ranked rows [user_id, score, tests, seconds, rank] for the week, cached for 10 minutes. */
    public static function rows(Carbon $weekStart, ?string $category = null, ?int $courseId = null): array
    {
        $start = self::weekStart($weekStart);
        $key = 'engage:lb:'.$start->toDateString().':'.($category ?: 'all').':'.($courseId ?: 0);
        $ttl = $start->copy()->addWeek()->isPast() ? now()->addDay() : now()->addMinutes(10);

        return Cache::remember($key, $ttl, function () use ($start, $category, $courseId) {
            $best = DB::table('exam_attempts')
                ->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')
                ->join('users', 'users.id', '=', 'exam_attempts.user_id')
                ->where('users.role', 'student')
                ->where('exam_attempts.status', 'marked')
                ->where('exams.is_practice', false)
                ->where(fn ($w) => $w->where('exams.result_mode', 'instant')->orWhereNotNull('exams.result_published_at'))
                ->whereBetween('exam_attempts.submitted_at', [$start->copy()->tz(config('app.timezone')), $start->copy()->addWeek()->tz(config('app.timezone'))])
                ->when($category, fn ($q) => $q->where('exams.category', $category))
                ->when($courseId, fn ($q) => $q->where('exams.course_id', $courseId))
                ->groupBy('exam_attempts.user_id', 'exam_attempts.exam_id')
                ->selectRaw('exam_attempts.user_id, MAX(exam_attempts.percentage) as pct, MIN(COALESCE(exam_attempts.duration_seconds, 0)) as secs');

            $rows = DB::query()->fromSub($best, 'b')
                ->groupBy('user_id')
                ->selectRaw('user_id, ROUND(AVG(pct), 2) as score, COUNT(*) as tests, SUM(secs) as seconds')
                ->orderByDesc('score')->orderBy('seconds')->orderByDesc('tests')->orderBy('user_id')
                ->get();

            $rank = 0;

            return $rows->map(fn ($r) => [
                'user_id' => (int) $r->user_id, 'score' => (float) $r->score, 'tests' => (int) $r->tests,
                'seconds' => (int) $r->seconds, 'rank' => ++$rank,
            ])->all();
        });
    }

    public static function rankOf(User $user, Carbon $weekStart, ?string $category = null, ?int $courseId = null): ?array
    {
        foreach (self::rows($weekStart, $category, $courseId) as $row) {
            if ($row['user_id'] === $user->id) {
                return $row;
            }
        }

        return null;
    }

    /** Previous weeks for the archive, newest first. */
    public static function weeks(int $count = 8): array
    {
        $current = self::weekStart();

        return collect(range(0, $count - 1))->map(fn ($i) => $current->copy()->subWeeks($i))->all();
    }

    /** "Rahima K." unless the admin allows full names. */
    public static function displayName(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '' || (string) setting('engage_leaderboard_full_names', '0') === '1') {
            return $name ?: __('Student');
        }
        $parts = preg_split('/\s+/u', $name);
        $first = $parts[0];
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1).'.' : '';

        return trim($first.' '.$last);
    }

    public static function categories(): array
    {
        return Exam::CATEGORIES;
    }
}
