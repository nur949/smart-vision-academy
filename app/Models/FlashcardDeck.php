<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class FlashcardDeck extends Model
{
    use HasActive;

    public const CACHE_KEY = 'toolstudy:decks';

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        static::saved(fn () => cache()->forget(self::CACHE_KEY.':counts'));
        static::deleted(fn () => cache()->forget(self::CACHE_KEY.':counts'));
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function cards()
    {
        return $this->hasMany(FlashcardCard::class, 'deck_id');
    }

    public function label(): string
    {
        return is_bn() && $this->title_bn ? $this->title_bn : $this->title;
    }

    public function url(): string
    {
        return route('tools.study.deck', $this->slug);
    }
}
