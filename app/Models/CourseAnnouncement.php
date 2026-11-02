<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Short update a teacher posts to one course, or one batch of it. */
class CourseAnnouncement extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['published_at' => 'datetime'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }

    /** Latest announcements a student in this enrollment should see. */
    public static function forEnrollment(Enrollment $enrollment, int $limit = 5): Collection
    {
        return self::published()->where('course_id', $enrollment->course_id)
            ->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))
            ->with('author:id,name')->latest('published_at')->limit($limit)->get();
    }
}
