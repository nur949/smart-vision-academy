<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One question of a challenge at a fixed position, with the correct option as it was when the set was made. */
class ChallengeQuestion extends Model
{
    public $timestamps = false;

    protected $fillable = ['challenge_id', 'position', 'question_id', 'correct_option'];

    protected $casts = ['position' => 'integer', 'correct_option' => 'integer'];

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
