<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A student's free MCQ practice set. Runs on a private exam (is_practice). */
class PracticeSession extends Model
{
    public const MODES = ['practice' => 'Practice mode', 'exam' => 'Exam mode'];

    protected $guarded = ['id'];

    protected $casts = ['settings' => 'array', 'question_ids' => 'array', 'answers' => 'array', 'finished_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }
}
