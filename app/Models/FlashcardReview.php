<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * One student's spaced-repetition state for one card: SM-2 ease factor with
 * Anki-style Again / Hard / Good / Easy buttons.
 */
class FlashcardReview extends Model
{
    public const RATINGS = ['again' => 1, 'hard' => 3, 'good' => 4, 'easy' => 5];

    // A forgotten card comes back in the same sitting rather than tomorrow.
    public const RELEARN_MINUTES = 10;

    protected $guarded = ['id'];

    protected $casts = [
        'ease' => 'float',
        'interval_days' => 'integer',
        'repetitions' => 'integer',
        'due_at' => 'datetime',
    ];

    public function card()
    {
        return $this->belongsTo(FlashcardCard::class, 'card_id');
    }

    /** Per deck for one student: cards due by the end of today and cards already started. */
    public static function deckStats(int $userId): Collection
    {
        return self::query()
            ->join('flashcard_cards', 'flashcard_cards.id', '=', 'flashcard_reviews.card_id')
            ->where('flashcard_reviews.user_id', $userId)
            ->where('flashcard_cards.is_active', true)
            ->groupBy('flashcard_cards.deck_id')
            ->selectRaw('flashcard_cards.deck_id, COUNT(*) as seen, SUM(CASE WHEN flashcard_reviews.due_at <= ? THEN 1 ELSE 0 END) as due', [now()->endOfDay()])
            ->get()
            ->keyBy('deck_id')
            ->map(fn ($row) => ['seen' => (int) $row->seen, 'due' => (int) $row->due]);
    }

    public function schedule(string $rating): void
    {
        $q = self::RATINGS[$rating];
        $ease = (float) ($this->ease ?: 2.5);
        $ease = max(1.3, round($ease + (0.1 - (5 - $q) * (0.08 + (5 - $q) * 0.02)), 2));
        $repetitions = (int) $this->repetitions;

        if ($q < 3) {
            $this->repetitions = 0;
            $this->interval_days = 0;
            $this->due_at = now()->addMinutes(self::RELEARN_MINUTES);
        } else {
            $previous = max(1, (int) $this->interval_days);
            $interval = match (true) {
                $repetitions === 0 => $rating === 'easy' ? 4 : 1,
                $repetitions === 1 => $rating === 'hard' ? 3 : 6,
                default => (int) round($previous * ($rating === 'hard' ? 1.2 : $ease)),
            };
            if ($rating === 'easy' && $repetitions > 0) {
                $interval = (int) round($interval * 1.3);
            }
            $this->repetitions = $repetitions + 1;
            $this->interval_days = max(1, min($interval, 3650));
            $this->due_at = now()->startOfDay()->addDays($this->interval_days);
        }

        $this->ease = $ease;
        $this->last_rating = $rating;
    }
}
