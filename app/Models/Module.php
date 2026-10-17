<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class)->ordered();
    }

    public function getLabelAttribute(): string
    {
        return ($this->course?->title ? $this->course->title.' / ' : '').$this->title;
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }
}
