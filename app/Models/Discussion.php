<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Discussion extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean', 'is_pinned' => 'boolean'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function replies()
    {
        return $this->hasMany(Discussion::class, 'parent_id')->where('is_approved', true)->oldest();
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }
}
