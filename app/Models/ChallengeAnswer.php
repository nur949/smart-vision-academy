<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A player's answer at one position; a null option means the question was skipped. */
class ChallengeAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['challenge_player_id', 'position', 'selected_option', 'is_correct', 'answered_at'];

    protected $casts = ['position' => 'integer', 'selected_option' => 'integer', 'is_correct' => 'boolean', 'answered_at' => 'datetime'];

    public function player()
    {
        return $this->belongsTo(ChallengePlayer::class, 'challenge_player_id');
    }
}
