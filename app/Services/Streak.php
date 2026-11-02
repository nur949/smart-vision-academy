<?php

namespace App\Services;

use App\Models\StudyDay;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Study days and streaks. A study day is recorded when a student completes a lesson,
 * submits an exam, answers a question bank or daily question, or reviews flashcards.
 */
class Streak
{
    public static function touch(?User $user): void
    {
        if (! $user || $user->isStaff()) {
            return;
        }
        $today = self::today()->toDateString();
        // One cheap cache check per request burst; the unique index is the real guard.
        if (Cache::get(self::touchedKey($user)) === $today) {
            return;
        }
        $inserted = StudyDay::insertOrIgnore(['user_id' => $user->id, 'date' => $today, 'created_at' => now()]);
        Cache::put(self::touchedKey($user), $today, now()->endOfDay());
        if ($inserted) {
            Cache::forget(self::statsKey($user));
            Badges::evaluate($user, ['streak_days']);
        }
    }

    /** current, longest, total, active_today and the set of study dates in the last 30 days. */
    public static function stats(User $user): array
    {
        return Cache::remember(self::statsKey($user), now()->endOfDay(), function () use ($user) {
            $dates = StudyDay::where('user_id', $user->id)->orderBy('date')->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->all();
            [$current, $longest] = self::runs($dates, self::today());
            $since = self::today()->subDays(29)->toDateString();

            return [
                'current' => $current,
                'longest' => $longest,
                'total' => count($dates),
                'active_today' => in_array(self::today()->toDateString(), $dates, true),
                'recent' => array_values(array_filter($dates, fn ($d) => $d >= $since)),
            ];
        });
    }

    /** Current streak counts today or, when today is not done yet, up to yesterday. */
    public static function runs(array $sortedDates, Carbon $today): array
    {
        $longest = 0;
        $run = 0;
        $prev = null;
        foreach ($sortedDates as $d) {
            $run = $prev && Carbon::parse($prev)->addDay()->toDateString() === $d ? $run + 1 : 1;
            $longest = max($longest, $run);
            $prev = $d;
        }
        $last = $prev;
        $current = $last && ($last === $today->toDateString() || $last === $today->copy()->subDay()->toDateString()) ? $run : 0;

        return [$current, $longest];
    }

    public static function today(): Carbon
    {
        return now('Asia/Dhaka')->startOfDay();
    }

    private static function statsKey(User $user): string
    {
        return 'engage:streak:'.$user->id.':'.self::today()->toDateString();
    }

    private static function touchedKey(User $user): string
    {
        return 'engage:touched:'.$user->id;
    }
}
