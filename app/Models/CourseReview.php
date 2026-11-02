<?php

namespace App\Models;

use App\Models\Concerns\HasDisplayName;
use Illuminate\Database\Eloquent\Model;

/** Student review on a course page. Shown after an admin approves it. */
class CourseReview extends Model
{
    use HasDisplayName;

    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean', 'is_verified' => 'boolean'];

    protected static function booted(): void
    {
        $forget = fn (self $r) => cache()->forget('stories.rating.'.$r->course_id);
        static::saved($forget);
        static::deleted($forget);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
