<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ForumQuestion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_hidden' => 'boolean', 'last_activity_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function answers()
    {
        return $this->hasMany(ForumAnswer::class, 'question_id');
    }

    public function acceptedAnswer()
    {
        return $this->belongsTo(ForumAnswer::class, 'accepted_answer_id');
    }

    public function scopeVisible(Builder $q): Builder
    {
        return $q->where('forum_questions.is_hidden', false);
    }

    public function url(): string
    {
        return route('forum.show', $this->slug);
    }

    public function excerpt(int $limit = 160): string
    {
        return Str::limit(preg_replace('/\s+/u', ' ', (string) $this->body), $limit);
    }

    /** Readable slug for Latin titles; Bangla titles fall back to "question" plus a random suffix. */
    public static function makeSlug(string $title): string
    {
        $base = trim(Str::limit(Str::slug($title), 80, ''), '-') ?: 'question';
        do {
            $slug = $base.'-'.Str::lower(Str::random(5));
        } while (self::where('slug', $slug)->exists());
        return $slug;
    }

    public function refreshCounts(): void
    {
        $this->forceFill([
            'answers_count' => $this->answers()->where('is_hidden', false)->count(),
            'last_activity_at' => now(),
        ])->save();
    }
}
