<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BlogPost extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'tags' => 'array',
        'published_at' => 'datetime',
        'is_featured' => 'boolean',
        'is_active' => 'boolean',
    ];

    public const CATEGORIES = [
        'study_tips' => 'Study tips',
        'exam_guide' => 'Exam guide',
        'career' => 'Career',
        'abroad' => 'Abroad',
        'nursing_practice' => 'Nursing practice',
    ];

    protected static function booted(): void
    {
        static::saving(function (BlogPost $post) {
            $post->reading_minutes = self::readingMinutes($post->body);
        });
    }

    /** Word count over whitespace, because str_word_count() does not understand Bangla script. */
    public static function readingMinutes(?string $html): int
    {
        $words = preg_split('/\s+/u', trim(strip_tags((string) $html)), -1, PREG_SPLIT_NO_EMPTY);

        return max(1, (int) ceil(count($words) / 200));
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeLatestFirst(Builder $q): Builder
    {
        return $q->orderByDesc('published_at')->orderByDesc('id');
    }

    public function categoryLabel(): ?string
    {
        return self::CATEGORIES[$this->category] ?? null;
    }

    public function url(): string
    {
        return route('blog.show', $this->slug);
    }

    public static function adminRules(Request $request): array
    {
        return ['published_at' => 'nullable|date'];
    }

    public function afterAdminSave(Request $request): void
    {
        if (! $this->author_id) {
            $this->forceFill(['author_id' => $request->user()->id])->saveQuietly();
        }
    }
}
