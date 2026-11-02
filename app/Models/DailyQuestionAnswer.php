<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyQuestionAnswer extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'correct' => 'boolean', 'chosen' => 'integer'];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
