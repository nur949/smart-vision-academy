<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VideoReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('is_approved', true);
    }

    public function scopeOrdered(Builder $q): Builder
    {
        return $q->orderBy('sort_order')->orderByDesc('id');
    }

    public function examLabel(): ?string
    {
        return $this->exam ? (SuccessEntry::EXAMS[$this->exam] ?? $this->exam) : null;
    }

    public function embedUrl(): ?string
    {
        return $this->video_url ? video_embed($this->video_url) : null;
    }

    /** Facebook does not allow our CSP frame list, so those links open on Facebook. */
    public function externalUrl(): ?string
    {
        return $this->video_url && ! $this->embedUrl() ? $this->video_url : null;
    }

    public function posterUrl(): ?string
    {
        return media($this->poster) ?: youtube_thumb($this->video_url);
    }
}
