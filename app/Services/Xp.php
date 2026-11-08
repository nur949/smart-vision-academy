<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Experience points and leagues. Every point is one row in xp_events, unique per
 * user, source and reference, so the same answer, lesson or exam never pays twice;
 * users.xp keeps the running total for the league lookup. Students only.
 *
 * League = lifetime XP band. The weekly race ranks the students of one league by
 * the XP they earned this week (Saturday to Friday, as the exam leaderboard).
 */
class Xp
{
    /** Points per activity. */
    public const POINTS = [
        'mcq_correct' => 3,
        'mcq_wrong' => 1,
        'daily_question' => 5,
        'daily_question_correct' => 5,
        'lesson' => 5,
        'exam' => 10,
        'exam_score_max' => 10,
        'practice_exam' => 5,
    ];

    /** League key => [name, lowest lifetime XP]. Ordered from the bottom up. */
    public const LEAGUES = [
        'bronze' => ['Bronze', 0],
        'silver' => ['Silver', 300],
        'gold' => ['Gold', 1000],
        'platinum' => ['Platinum', 3000],
        'diamond' => ['Diamond', 8000],
    ];

    /** Record points once. Returns the points added, 0 when this reference already paid. */
    public static function award(?User $user, string $source, string $ref, int $points, ?Carbon $at = null): int
    {
        if (! $user || $points <= 0 || $user->isStaff()) {
            return 0;
        }
        $added = DB::table('xp_events')->insertOrIgnore([
            'user_id' => $user->id, 'source' => $source, 'ref' => mb_substr($ref, 0, 60), 'points' => $points,
            'created_at' => ($at ?? now())->copy()->tz(config('app.timezone')),
        ]);
        if (! $added) {
            return 0;
        }
        DB::table('users')->where('id', $user->id)->increment('xp', $points);

        return $points;
    }

    /** A question-bank or daily-set MCQ: paid once per question per day, more when right. */
    public static function mcqAnswered(?User $user, int $questionId, bool $correct, string $prefix = 'q'): int
    {
        $ref = $prefix.$questionId.':'.now('Asia/Dhaka')->toDateString();

        return self::award($user, 'mcq', $ref, $correct ? self::POINTS['mcq_correct'] : self::POINTS['mcq_wrong']);
    }

    public static function examPoints(?float $percentage, bool $practice): int
    {
        if ($practice) {
            return self::POINTS['practice_exam'];
        }

        return self::POINTS['exam'] + (int) floor(max(0, min(100, (float) $percentage)) / 100 * self::POINTS['exam_score_max']);
    }

    /** League for a lifetime total, with the next one and progress towards it. */
    public static function league(int $xp): array
    {
        $keys = array_keys(self::LEAGUES);
        $current = 'bronze';
        foreach (self::LEAGUES as $key => [, $min]) {
            if ($xp >= $min) {
                $current = $key;
            }
        }
        $i = array_search($current, $keys, true);
        $next = $keys[$i + 1] ?? null;
        $min = self::LEAGUES[$current][1];
        $nextMin = $next ? self::LEAGUES[$next][1] : null;

        return [
            'key' => $current, 'name' => self::LEAGUES[$current][0], 'min' => $min,
            'next' => $next, 'next_name' => $next ? self::LEAGUES[$next][0] : null, 'next_min' => $nextMin,
            'to_next' => $nextMin ? $nextMin - $xp : null,
            'pct' => $nextMin ? (int) floor(($xp - $min) / ($nextMin - $min) * 100) : 100,
        ];
    }

    /**
     * This week's race in one league: [user_id, week_xp, rank] for students who earned XP,
     * plus how many students the league holds. Cached for 5 minutes.
     */
    public static function race(string $league, ?Carbon $weekStart = null): array
    {
        $start = Leaderboard::weekStart($weekStart);
        $keys = array_keys(self::LEAGUES);
        $min = self::LEAGUES[$league][1];
        $next = $keys[array_search($league, $keys, true) + 1] ?? null;
        $max = $next ? self::LEAGUES[$next][1] - 1 : PHP_INT_MAX;

        return Cache::remember('xp:race:'.$league.':'.$start->toDateString(), now()->addMinutes(5), function () use ($start, $min, $max) {
            $rows = DB::table('xp_events as e')->join('users as u', 'u.id', '=', 'e.user_id')
                ->where('u.role', 'student')->whereBetween('u.xp', [$min, $max])
                ->whereBetween('e.created_at', [$start->copy()->tz(config('app.timezone')), $start->copy()->addWeek()->tz(config('app.timezone'))])
                ->groupBy('e.user_id')->selectRaw('e.user_id, SUM(e.points) as week_xp')
                ->orderByDesc('week_xp')->orderBy('e.user_id')->get();
            $rank = 0;

            return [
                'members' => DB::table('users')->where('role', 'student')->whereBetween('xp', [$min, $max])->count(),
                'rows' => $rows->map(fn ($r) => ['user_id' => (int) $r->user_id, 'week_xp' => (int) $r->week_xp, 'rank' => ++$rank])->all(),
            ];
        });
    }

    /** Everything the dashboard card and the league page need about one student. */
    public static function summary(User $user): array
    {
        $xp = (int) DB::table('users')->where('id', $user->id)->value('xp');
        $league = self::league($xp);
        $race = self::race($league['key']);
        // Own points are read fresh so a new answer shows at once; the others come from the cached race.
        $start = Leaderboard::weekStart();
        $weekXp = (int) DB::table('xp_events')->where('user_id', $user->id)
            ->whereBetween('created_at', [$start->copy()->tz(config('app.timezone')), $start->copy()->addWeek()->tz(config('app.timezone'))])->sum('points');
        $ahead = collect($race['rows'])->filter(fn ($r) => $r['user_id'] !== $user->id && $r['week_xp'] > $weekXp)->count();

        return [
            'xp' => $xp, 'league' => $league, 'members' => max($race['members'], 1),
            'week_xp' => $weekXp, 'rank' => $weekXp > 0 ? $ahead + 1 : null,
        ];
    }
}
