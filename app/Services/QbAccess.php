<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Paper;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Question Bank under Smart Vision Pro. Without Pro a learner gets a taste: the first few
 * answers of every paper, plus a small daily allowance of answers and practice anywhere else.
 * Pro (the same subscription that opens paid tests), staff, and optionally course students
 * have everything. Papers marked free are open to all.
 */
class QbAccess
{
    protected static array $memo = [];

    public static function enabled(): bool
    {
        return (bool) setting('qb_pro_enabled', true);
    }

    public static function freeQuestions(): int
    {
        return max(0, (int) setting('qb_free_questions', 10));
    }

    public static function dailyAllowance(): int
    {
        return max(0, (int) setting('qb_free_daily', 20));
    }

    public static function isPro(?User $user): bool
    {
        if (! self::enabled()) {
            return true;
        }
        if (! $user) {
            return false;
        }

        return self::$memo[$user->id]['pro'] ??= $user->isStaff()
            || ExamAccess::subscription($user) !== null
            || (setting('qb_pro_with_course', true) && Enrollment::where('user_id', $user->id)->where('status', 'approved')
                ->where(fn ($q) => $q->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()))->exists());
    }

    public static function forget(int $userId): void
    {
        unset(self::$memo[$userId]);
    }

    /** The whole paper is open: Pro, or a paper the office marked free. */
    public static function paperOpen(?User $user, Paper $paper): bool
    {
        return $paper->is_free || self::isPro($user);
    }

    /** Ids of the paper's first questions, in original order, that anyone may see answered. */
    public static function freeInPaper(Paper $paper): array
    {
        return DB::table('paper_question')->where('paper_id', $paper->id)
            ->orderBy('number')->orderBy('question_id')->limit(self::freeQuestions())->pluck('question_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function remaining(?User $user): int
    {
        if (self::isPro($user)) {
            return PHP_INT_MAX;
        }
        if (! $user) {
            return 0;
        }
        $used = (int) DB::table('qb_daily_usage')->where('user_id', $user->id)->where('day', today()->toDateString())->value('used');

        return max(0, self::dailyAllowance() - $used);
    }

    /**
     * Charge question ids against today's allowance. Ids already charged today are free again,
     * new ones are granted while the allowance lasts. Returns the ids the learner may see.
     */
    public static function consume(User $user, array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (! $ids || self::isPro($user)) {
            return $ids;
        }

        return DB::transaction(function () use ($user, $ids) {
            $day = today()->toDateString();
            DB::table('qb_daily_usage')->insertOrIgnore(['user_id' => $user->id, 'day' => $day, 'question_ids' => '[]', 'used' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('qb_daily_usage')->where('user_id', $user->id)->where('day', $day)->lockForUpdate()->first();
            $seen = array_map('intval', json_decode((string) $row->question_ids, true) ?: []);
            $left = max(0, self::dailyAllowance() - count($seen));
            $new = array_slice(array_values(array_diff($ids, $seen)), 0, $left);
            if ($new) {
                $seen = array_merge($seen, $new);
                DB::table('qb_daily_usage')->where('id', $row->id)->update(['question_ids' => json_encode($seen), 'used' => count($seen), 'updated_at' => now()]);
            }

            return array_values(array_intersect($ids, $seen));
        });
    }

    /** What a locked request tells the learner, and where to go next. */
    public static function lockPayload(?User $user): array
    {
        return [
            'locked' => true,
            'message' => $user
                ? __('You have used today\'s free answers. Smart Vision Pro opens every answer, practice and exam.')
                : __('Log in to see more answers free each day, or get Smart Vision Pro for everything.'),
            'upgrade_url' => $user ? route('exampro.subscribe') : route('login'),
            'upgrade_label' => $user ? __('Get Pro') : __('Log in'),
        ];
    }
}
