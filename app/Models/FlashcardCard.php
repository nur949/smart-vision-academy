<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class FlashcardCard extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget(FlashcardDeck::CACHE_KEY.':counts'));
        static::deleted(fn () => cache()->forget(FlashcardDeck::CACHE_KEY.':counts'));
    }

    public function deck()
    {
        return $this->belongsTo(FlashcardDeck::class, 'deck_id');
    }

    /** Shape sent to the flashcard player; rendered with textContent only. */
    public function toPlayer(): array
    {
        return [
            'id' => $this->id,
            'front' => is_bn() && $this->front_bn ? $this->front_bn : $this->front,
            'back' => is_bn() && $this->back_bn ? $this->back_bn : $this->back,
            'image' => media($this->image),
        ];
    }
}
