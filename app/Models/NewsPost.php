<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['gallery' => 'array', 'event_at' => 'datetime', 'published_at' => 'datetime', 'is_active' => 'boolean', 'is_featured' => 'boolean'];

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function typeLabel(): string
    {
        return Taxonomy::NEWS_TYPES[$this->type] ?? 'News';
    }

    public function isUpcoming(): bool
    {
        return $this->type === 'event' && $this->event_at && $this->event_at->isFuture();
    }

    public function url(): string
    {
        return route('news.show', $this->slug);
    }
}
