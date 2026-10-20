<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'is_public' => 'boolean', 'is_pinned' => 'boolean',
        'publish_at' => 'datetime', 'expires_at' => 'datetime',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function categoryLabel(): string
    {
        return Taxonomy::NOTICE_CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_active', true)->where(fn ($w) => $w->whereNull('publish_at')->orWhere('publish_at', '<=', now()));
    }

    /** Public, published and not expired. */
    public function scopeCurrent(Builder $q): Builder
    {
        return $q->published()->where('is_public', true)
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Public notices whose expiry has passed. */
    public function scopeArchived(Builder $q): Builder
    {
        return $q->published()->where('is_public', true)->whereNotNull('expires_at')->where('expires_at', '<=', now());
    }

    /** Notices for a student: course or batch notices for their active enrollments. */
    public function scopeForEnrollments(Builder $q, $enrollments): Builder
    {
        return $q->published()->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(function ($w) use ($enrollments) {
                foreach ($enrollments as $e) {
                    $w->orWhere(fn ($x) => $x->where('course_id', $e->course_id)->where(fn ($b) => $b->whereNull('batch_id')->orWhere('batch_id', $e->batch_id)));
                }
                $w->orWhereRaw('1 = 0');
            });
    }

    public function publishedAt()
    {
        return $this->publish_at ?? $this->created_at;
    }

    public function isNew(): bool
    {
        return $this->publishedAt()?->gt(now()->subDays(7)) ?? false;
    }
}
