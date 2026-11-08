<?php

namespace App\Services;

use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * E-Question Builder rules. Free learners build papers up to the size set in settings, Pro has no
 * limit beyond a technical cap that keeps the print page usable. Answers and explanations go into
 * a paper only for Pro, and only for questions whose answers the learner may already see in the
 * Question Bank (released papers they can open), checked again every time the paper is printed.
 */
class Eqb
{
    /** Upper bound for any paper or basket, Pro included. */
    public const HARD_CAP = 300;

    public const MAX_PAPERS = 100;

    protected static array $basket = [];

    public static function enabled(): bool
    {
        return (bool) setting('eqb_enabled', true);
    }

    public static function freeLimit(): int
    {
        return max(1, min(self::HARD_CAP, (int) setting('eqb_free_questions', 20)));
    }

    public static function isPro(?User $user): bool
    {
        return QbAccess::isPro($user);
    }

    /** Most questions this learner may put in one paper (and so in the basket). */
    public static function limitFor(?User $user): int
    {
        return self::isPro($user) ? self::HARD_CAP : self::freeLimit();
    }

    /** Basket question ids in the order they were added, memoised per request. */
    public static function basketIds(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return self::$basket[$user->id] ??= DB::table('eqb_basket_items')->where('user_id', $user->id)
            ->orderBy('id')->pluck('question_id')->map(fn ($id) => (int) $id)->all();
    }

    public static function forgetBasket(int $userId): void
    {
        unset(self::$basket[$userId]);
    }

    /** Active questions for the given ids, keyed and returned in the same order. */
    public static function questionsInOrder(array $ids): Collection
    {
        if (! $ids) {
            return collect();
        }
        $rows = Question::whereIn('id', $ids)->where('is_active', true)->with('subject:id,name,name_bn')->get()->keyBy('id');

        return collect($ids)->map(fn ($id) => $rows->get($id))->filter()->values();
    }

    /** Whether the answer key and explanation options are open to this learner at all. */
    public static function answersAllowed(?User $user): bool
    {
        return $user !== null && self::isPro($user);
    }

    /** Of the given question ids, those whose answers may be printed for this learner. */
    public static function answerableIds(?User $user, array $ids): array
    {
        if (! self::answersAllowed($user) || ! $ids) {
            return [];
        }

        return Question::answerableIds($ids, $user);
    }

    /** Marks a question carries in a built paper: written questions keep their own marks when set. */
    public static function marksFor(Question $q, float $perQuestion): float
    {
        return ! $q->isMcq() && (float) $q->marks > 0 ? (float) $q->marks : $perQuestion;
    }

    public static function totalMarks(Collection $questions, float $perQuestion): float
    {
        return round($questions->sum(fn (Question $q) => self::marksFor($q, $perQuestion)), 2);
    }
}
