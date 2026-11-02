<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Resource extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_featured' => 'boolean', 'allow_download' => 'boolean'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function book()
    {
        return $this->belongsTo(Book::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function likes()
    {
        return $this->belongsToMany(User::class, 'resource_likes')->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(ResourceComment::class);
    }

    public function isLikedBy(?User $user): bool
    {
        return $user ? $this->likes()->whereKey($user->id)->exists() : false;
    }

    public function typeLabel(): string
    {
        return Taxonomy::RESOURCE_TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'video' => 'play-circle', 'model_test', 'practice' => 'clipboard-check', 'routine' => 'calendar',
            'syllabus' => 'list', 'cv' => 'briefcase', 'supplement' => 'book-open', default => 'file-text',
        };
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Listed on the public Free Resources page. */
    public function scopeListed(Builder $q): Builder
    {
        return $q->active()->whereIn('access', ['public', 'login']);
    }

    /** Null when the user may open it, otherwise "login" or a message. */
    public function accessError(?User $user): ?string
    {
        if (! $this->is_active) {
            return __('This resource is not available.');
        }
        if ($this->access === 'public') {
            return null;
        }
        if (! $user) {
            return 'login';
        }
        if ($user->isStaff() || $this->access === 'login') {
            return null;
        }
        if ($this->access === 'course' && $user->hasCourseAccess($this->course_id)) {
            return null;
        }
        if ($this->access === 'batch' && $user->hasCourseAccess($this->batch?->course_id, $this->batch_id)) {
            return null;
        }
        return __('This resource is only for approved students of :course.', ['course' => $this->course?->title ?? $this->batch?->course?->title ?? __('the course')]);
    }

    /** Public files live in public/uploads; restricted files are stored privately. */
    public function isPrivateFile(): bool
    {
        return $this->file && str_starts_with($this->file, 'private/');
    }

    public function url(): string
    {
        return route('resources.show', $this->slug);
    }
}
