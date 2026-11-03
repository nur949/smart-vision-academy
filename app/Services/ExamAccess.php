<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamPurchase;
use App\Models\ExamSubscription;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Who may start a paid test: an active monthly subscription, a pack that
 * contains the test and is still within its validity, or an enrollment in
 * the test's course (the existing course rule).
 */
class ExamAccess
{
    /** Per-request memo so a page of test cards runs two queries, not two per card. */
    protected static array $memo = [];

    public static function allows(User $user, Exam $exam): bool
    {
        if ($exam->course_id && $user->hasCourseAccess($exam->course_id, $exam->batch_id)) {
            return true;
        }

        return self::subscription($user) !== null || in_array($exam->id, self::packExamIds($user), true);
    }

    public static function subscription(User $user): ?ExamSubscription
    {
        return self::memo($user->id, 'sub', fn () => ExamSubscription::where('user_id', $user->id)->current()->orderByDesc('ends_at')->first());
    }

    /** @return int[] exam ids unlocked by the student's valid packs */
    public static function packExamIds(User $user): array
    {
        return self::memo($user->id, 'packs', fn () => DB::table('exam_pack_exam')
            ->whereIn('exam_pack_id', ExamPurchase::where('user_id', $user->id)->activePacks()->select('exam_pack_id'))
            ->pluck('exam_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
    }

    public static function forget(int $userId): void
    {
        unset(self::$memo[$userId]);
        QbAccess::forget($userId);
    }

    protected static function memo(int $userId, string $key, callable $fn): mixed
    {
        if (! array_key_exists($key, self::$memo[$userId] ?? [])) {
            self::$memo[$userId][$key] = $fn();
        }

        return self::$memo[$userId][$key];
    }
}
