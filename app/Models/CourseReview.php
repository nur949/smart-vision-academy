<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Student review on a course page. Shown after an admin approves it. */
class CourseReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_approved' => 'boolean'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
