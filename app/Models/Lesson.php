<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use App\Models\Concerns\NeedsApproval;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasActive, NeedsApproval;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'allow_download' => 'boolean', 'is_preview' => 'boolean',
        'live_at' => 'datetime', 'publish_at' => 'datetime', 'expires_at' => 'datetime',
        'reviewed_at' => 'datetime', 'students_notified_at' => 'datetime',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    /** Materials students may see; teacher uploads waiting for review stay out. */
    public function materials()
    {
        return $this->hasMany(LessonMaterial::class)->where('lesson_materials.approval_status', 'approved')->orderBy('sort_order');
    }

    public function allMaterials()
    {
        return $this->hasMany(LessonMaterial::class)->orderBy('sort_order');
    }

    public function typeLabel(): string
    {
        return Taxonomy::LESSON_TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'video' => 'play-circle', 'live' => 'live', 'pdf' => 'file-text', 'assignment' => 'pen',
            'practice' => 'clipboard-check', 'exam' => 'timer', default => 'book-open',
        };
    }

    /** Published and not expired. */
    public function isAvailable(): bool
    {
        return $this->is_active && $this->isApproved() && (! $this->publish_at || $this->publish_at->isPast()) && (! $this->expires_at || $this->expires_at->isFuture());
    }

    /** Course outlines list active lessons; a teacher upload waiting for review is not active yet. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->where('lessons.is_active', true)->where('lessons.approval_status', 'approved');
    }

    public function scopeAvailable(Builder $q): Builder
    {
        return $q->where('lessons.is_active', true)->where('lessons.approval_status', 'approved')
            ->where(fn ($w) => $w->whereNull('lessons.publish_at')->orWhere('lessons.publish_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('lessons.expires_at')->orWhere('lessons.expires_at', '>', now()));
    }

    /** Lessons a student in this enrollment can see (course-wide modules plus their batch modules). */
    public static function visibleFor(Enrollment $enrollment): Builder
    {
        return self::query()->available()
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('modules.course_id', $enrollment->course_id)
            ->where('modules.is_active', true)
            ->where(fn ($w) => $w->whereNull('modules.batch_id')->orWhere('modules.batch_id', $enrollment->batch_id))
            ->select('lessons.*');
    }

    /** Embeddable URL for YouTube, Vimeo or Google Drive links. */
    public function embedUrl(): ?string
    {
        return video_embed($this->video_url);
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('module.course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }
}
