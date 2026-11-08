<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One station of an attempt. Phases: waiting, reading (task card only),
 * station (timed), marking (checklist, untimed), done, missed.
 */
class OsceAttemptStation extends Model
{
    public const MARKS = ['done' => 1.0, 'partial' => 0.5, 'not' => 0.0];

    protected $fillable = [
        'osce_attempt_id', 'position', 'osce_checklist_id', 'station', 'phase', 'reading_ends_at', 'started_at',
        'ends_at', 'finished_at', 'marked_at', 'timed_out', 'marks', 'global_rating', 'comment',
        'score', 'total', 'percentage', 'passed',
    ];

    protected $casts = [
        'station' => 'array',
        'marks' => 'array',
        'timed_out' => 'boolean',
        'passed' => 'boolean',
        'position' => 'integer',
        'global_rating' => 'integer',
        'score' => 'float',
        'total' => 'float',
        'percentage' => 'float',
        'reading_ends_at' => 'datetime',
        'started_at' => 'datetime',
        'ends_at' => 'datetime',
        'finished_at' => 'datetime',
        'marked_at' => 'datetime',
    ];

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(OsceAttempt::class, 'osce_attempt_id');
    }

    public function snap(string $key, $default = null)
    {
        return $this->station[$key] ?? $default;
    }

    public function items(): array
    {
        return (array) $this->snap('items', []);
    }

    public function typeLabel(): string
    {
        return OsceChecklist::TYPES[$this->snap('type')] ?? OsceChecklist::TYPES['procedure'];
    }

    public function markFor(int $index): ?string
    {
        return $this->marks[$index] ?? null;
    }

    public function secondsLeft(): int
    {
        $end = match ($this->phase) {
            'reading' => $this->reading_ends_at,
            'station' => $this->ends_at,
            default => null,
        };

        // Rounded up, so the page never reloads a moment before the server agrees the time is over.
        return $end ? max(0, (int) ceil(now()->diffInSeconds($end, false))) : 0;
    }

    public function isScored(): bool
    {
        return in_array($this->phase, ['done', 'missed'], true);
    }
}
