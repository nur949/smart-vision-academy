<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LessonProgress extends Model
{
    protected $table = 'lesson_progress';

    protected $guarded = ['id'];

    protected $casts = ['viewed_at' => 'datetime', 'completed_at' => 'datetime'];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }
}
