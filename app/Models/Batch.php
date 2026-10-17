<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Batch extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'is_open' => 'boolean', 'start_date' => 'date', 'end_date' => 'date'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function enrollments()
    {
        return $this->hasMany(Enrollment::class);
    }

    public function getLabelAttribute(): string
    {
        return ($this->course?->title ? $this->course->title.' / ' : '').$this->name;
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor()
            ? $q->where(fn ($w) => $w->where('instructor_id', $user->id)->orWhereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            : $q;
    }
}
