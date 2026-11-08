<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One side of a challenge: the server clock, the current question and the totals. */
class ChallengePlayer extends Model
{
    protected $fillable = [
        'challenge_id', 'user_id', 'role', 'position', 'started_at', 'deadline_at', 'finished_at',
        'correct', 'wrong', 'unanswered', 'time_ms',
    ];

    protected $casts = [
        'started_at' => 'datetime', 'deadline_at' => 'datetime', 'finished_at' => 'datetime',
        'position' => 'integer', 'correct' => 'integer', 'wrong' => 'integer', 'unanswered' => 'integer', 'time_ms' => 'integer',
    ];

    public function challenge()
    {
        return $this->belongsTo(Challenge::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(ChallengeAnswer::class)->orderBy('position');
    }

    public function hasStarted(): bool
    {
        return $this->started_at !== null;
    }

    public function isDone(): bool
    {
        return $this->finished_at !== null;
    }

    public function isPlaying(): bool
    {
        return $this->hasStarted() && ! $this->isDone();
    }

    public function secondsLeft(): int
    {
        if (! $this->deadline_at) {
            return 0;
        }

        return max(0, (int) ceil(now()->diffInMilliseconds($this->deadline_at, false) / 1000));
    }

    public function timeLabel(): string
    {
        if ($this->time_ms === null) {
            return '-';
        }
        $s = (int) round($this->time_ms / 1000);

        return num(intdiv($s, 60)).':'.num(str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT));
    }
}
