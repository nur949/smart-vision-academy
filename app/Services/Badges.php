<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\DailyQuestionAnswer;
use App\Models\LessonProgress;
use App\Models\QbPracticeAnswer;
use App\Models\User;
use App\Models\UserBadge;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Badge rules run on cheap counts. evaluate() is called wherever progress changes;
 * pass $rules to check only the rules that action can move.
 */
class Badges
{
    public static function active(): Collection
    {
        // Plain arrays in the cache: the cache store refuses to unserialize model classes.
        $rows = Cache::remember('engage:badges', now()->addHour(), fn () => Badge::active()->ordered()->get()->map->getAttributes()->all());

        return Badge::hydrate($rows)->toBase();
    }

    /** Awards every badge the student has reached. Returns the newly earned badges. */
    public static function evaluate(?User $user, ?array $rules = null): Collection
    {
        if (! $user || $user->isStaff()) {
            return collect();
        }
        $earned = UserBadge::where('user_id', $user->id)->pluck('badge_id')->all();
        $open = self::active()->reject(fn (Badge $b) => in_array($b->id, $earned, true))
            ->when($rules, fn ($c) => $c->whereIn('rule', $rules));
        if ($open->isEmpty()) {
            return collect();
        }
        $metrics = self::metrics($user, $open->pluck('rule')->unique()->all());
        $new = collect();
        foreach ($open as $badge) {
            if (self::reached($badge, $metrics[$badge->rule] ?? null)) {
                $created = UserBadge::firstOrCreate(
                    ['user_id' => $user->id, 'badge_id' => $badge->id],
                    ['earned_at' => now(), 'context' => ['value' => $metrics[$badge->rule]]],
                );
                if ($created->wasRecentlyCreated) {
                    $new->push($badge);
                }
            }
        }

        return $new;
    }

    /** Badge list with earned state and progress for the achievements page. */
    public static function progressFor(User $user): Collection
    {
        $badges = self::active();
        $earned = UserBadge::where('user_id', $user->id)->get()->keyBy('badge_id');
        $metrics = self::metrics($user, $badges->pluck('rule')->unique()->all());

        return $badges->map(function (Badge $b) use ($earned, $metrics) {
            $value = $metrics[$b->rule] ?? null;
            $got = $earned->get($b->id);
            if ($b->rule === 'leaderboard_top') {
                $pct = $got ? 100 : 0;
            } else {
                $pct = $got ? 100 : (int) min(100, floor(((int) $value) / max(1, $b->threshold) * 100));
            }

            return ['badge' => $b, 'earned' => $got, 'value' => $value, 'pct' => $pct];
        });
    }

    private static function reached(Badge $badge, $value): bool
    {
        if ($value === null) {
            return false;
        }

        return $badge->rule === 'leaderboard_top' ? $value <= $badge->threshold : $value >= $badge->threshold;
    }

    /** Only the requested rules are counted. */
    public static function metrics(User $user, array $rules): array
    {
        $out = [];
        foreach ($rules as $rule) {
            $out[$rule] = match ($rule) {
                'lessons_completed' => LessonProgress::where('user_id', $user->id)->whereNotNull('completed_at')->count(),
                'course_progress' => (int) ($user->enrollments()->whereIn('status', ['approved', 'completed'])->with('course:id')->get()
                    ->map->progress()->max() ?? 0),
                'tests_passed' => DB::table('exam_attempts')->join('exams', 'exams.id', '=', 'exam_attempts.exam_id')
                    ->where('exam_attempts.user_id', $user->id)->where('exam_attempts.passed', true)
                    ->where('exams.is_practice', false)->whereIn('exams.category', ['model_test', 'paper'])
                    ->distinct()->count('exam_attempts.exam_id'),
                'streak_days' => Streak::stats($user)['longest'],
                'qb_answered' => QbPracticeAnswer::where('user_id', $user->id)->count()
                    + DailyQuestionAnswer::where('user_id', $user->id)->count(),
                'leaderboard_top' => self::bestRecentRank($user),
                default => null,
            };
        }

        return $out;
    }

    /** Best overall rank in the last four finished weeks; null when not ranked. */
    private static function bestRecentRank(User $user): ?int
    {
        $ranks = collect(range(1, 4))
            ->map(fn ($i) => Leaderboard::rankOf($user, Leaderboard::weekStart()->subWeeks($i))['rank'] ?? null)
            ->filter();

        return $ranks->isEmpty() ? null : (int) $ranks->min();
    }
}
