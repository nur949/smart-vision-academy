<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class GkAffair extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'affair_date' => 'date',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
    ];

    public const CATEGORIES = [
        'national' => 'National',
        'international' => 'International',
        'science_tech' => 'Science and Technology',
        'sports' => 'Sports',
        'health' => 'Health and Nursing',
        'general' => 'General Knowledge',
    ];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)->where('affair_date', '<=', now()->toDateString());
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('affair_date')->orderBy('sort_order')->orderByDesc('id');
    }

    public function categoryLabel(): ?string
    {
        return $this->category ? (self::CATEGORIES[$this->category] ?? $this->category) : null;
    }

    public function url(): string
    {
        return route('gk.show', $this->slug);
    }
}
