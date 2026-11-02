<?php

namespace App\Services;

use App\Models\DailyQuestionAnswer;
use App\Models\Question;
use Illuminate\Support\Facades\Cache;

/**
 * "Today's question": one MCQ per Dhaka day, picked deterministically from questions
 * that sit in at least one active, public paper whose answers are released, so the
 * answer shown here is never one the question bank still keeps hidden.
 */
class DailyQuestion
{
    public static function enabled(): bool
    {
        return (string) setting('engage_daily_question', '1') === '1';
    }

    public static function date(): string
    {
        return Streak::today()->toDateString();
    }

    /** Cached payload for the day, or null when no released MCQ exists. */
    public static function today(): ?array
    {
        $date = self::date();

        return Cache::remember('engage:dq:'.$date, now('Asia/Dhaka')->endOfDay(), function () use ($date) {
            $pool = Question::query()->where('is_active', true)->where('type', 'mcq')
                ->whereNotNull('correct_option')->whereNotNull('options')
                ->whereHas('papers', fn ($p) => $p->where('papers.is_active', true)->where('papers.answers_released', true)->where('papers.access', 'public'));
            $count = (clone $pool)->count();
            if (! $count) {
                return null;
            }
            $q = (clone $pool)->orderBy('id')->skip(crc32('svdq'.$date) % $count)->first(['id', 'question', 'image', 'options', 'correct_option', 'explanation']);
            if (! $q || count((array) $q->options) < 2) {
                return null;
            }

            return [
                'id' => $q->id, 'question' => $q->question, 'image' => $q->image,
                'options' => array_values((array) $q->options), 'correct' => (int) $q->correct_option,
                'explanation' => $q->explanation ? \Illuminate\Support\Str::limit(plain($q->explanation), 400) : null,
            ];
        });
    }

    /** Logged-in answers only: guests are not counted, so the numbers stay honest. */
    public static function stats(): array
    {
        $date = self::date();

        return Cache::remember('engage:dq-stats:'.$date, now()->addMinute(), function () use ($date) {
            $row = DailyQuestionAnswer::where('date', $date)->selectRaw('COUNT(*) as total, SUM(correct) as right_count')->first();
            $total = (int) ($row->total ?? 0);

            return ['total' => $total, 'pct' => $total ? (int) round(((int) $row->right_count) / $total * 100) : 0];
        });
    }

    public static function forgetStats(): void
    {
        Cache::forget('engage:dq-stats:'.self::date());
    }
}
