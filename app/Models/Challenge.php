<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A 1 vs 1 MCQ challenge. Flow and scoring live in App\Services\Challenges. */
class Challenge extends Model
{
    public const MODES = ['invite' => 'Invite a student', 'link' => 'Share a link', 'public' => 'Open to anyone'];

    public const SOURCES = ['paper' => 'Question bank paper', 'subject' => 'Subject or topic'];

    public const STATUSES = [
        'waiting' => 'Waiting', 'active' => 'In progress', 'finished' => 'Finished',
        'expired' => 'Expired', 'declined' => 'Declined', 'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'code', 'creator_id', 'opponent_id', 'mode', 'invite_token', 'source', 'paper_id', 'subject_id', 'topic',
        'question_count', 'time_limit_seconds', 'status', 'winner_id', 'is_draw', 'expires_at', 'accepted_at', 'finished_at',
    ];

    protected $hidden = ['invite_token'];

    protected $casts = [
        'is_draw' => 'boolean', 'expires_at' => 'datetime', 'accepted_at' => 'datetime', 'finished_at' => 'datetime',
        'question_count' => 'integer', 'time_limit_seconds' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public static function newCode(): string
    {
        do {
            $code = Str::upper(Str::random(10));
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function opponent()
    {
        return $this->belongsTo(User::class, 'opponent_id');
    }

    public function winner()
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function paper()
    {
        return $this->belongsTo(Paper::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function items()
    {
        return $this->hasMany(ChallengeQuestion::class)->orderBy('position');
    }

    public function players()
    {
        return $this->hasMany(ChallengePlayer::class);
    }

    /** Challenges this user made or plays in. */
    public function scopeInvolving(Builder $q, int $userId): Builder
    {
        return $q->where(fn ($w) => $w->where('creator_id', $userId)->orWhere('opponent_id', $userId));
    }

    public function involves(?User $user): bool
    {
        return $user && ($this->creator_id === $user->id || $this->opponent_id === $user->id);
    }

    public function playerFor(?User $user): ?ChallengePlayer
    {
        return $user ? $this->players->firstWhere('user_id', $user->id) : null;
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['waiting', 'active'], true);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** What the challenge is about, for list rows and headings. */
    public function title(): string
    {
        if ($this->source === 'paper') {
            return $this->paper ? $this->paper->label() : __('Removed paper');
        }
        $subject = $this->subject ? $this->subject->label() : __('Removed subject');

        return $this->topic ? $subject.': '.$this->topic : $subject;
    }

    public function minutesLabel(): string
    {
        $m = intdiv($this->time_limit_seconds, 60);
        $s = $this->time_limit_seconds % 60;

        return $s ? __(':m min :s sec', ['m' => num($m), 's' => num($s)]) : __(':m min', ['m' => num($m)]);
    }
}
