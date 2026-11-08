<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OsceAttempt extends Model
{
    public const STATUSES = ['in_progress' => 'In progress', 'completed' => 'Completed'];

    public const MODES = ['practice' => 'Practice', 'examined' => 'Examined'];

    protected $fillable = [
        'code', 'osce_exam_id', 'user_id', 'examiner_id', 'mode', 'status', 'current_position',
        'score', 'total', 'percentage', 'passed', 'stations_passed', 'started_at', 'completed_at',
    ];

    protected $casts = [
        'score' => 'float',
        'total' => 'float',
        'percentage' => 'float',
        'passed' => 'boolean',
        'current_position' => 'integer',
        'user_id' => 'integer',
        'examiner_id' => 'integer',
        'stations_passed' => 'integer',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function exam(): BelongsTo
    {
        return $this->belongsTo(OsceExam::class, 'osce_exam_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function stations(): HasMany
    {
        return $this->hasMany(OsceAttemptStation::class)->orderBy('position');
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor()
            ? $q->where(fn ($w) => $w->where('examiner_id', $user->id)->orWhereHas('exam', fn ($e) => $e->forStaff($user)))
            : $q;
    }

    public function isOpen(): bool
    {
        return $this->status === 'in_progress';
    }

    public function isExamined(): bool
    {
        return $this->mode === 'examined';
    }

    /** The person who runs the stations: the examiner, or the candidate in practice mode. */
    public function isRunBy(User $user): bool
    {
        return $this->isExamined()
            ? $this->examiner_id === $user->id || ($user->isSuperAdmin() && $user->hasPermission('exams'))
            : $this->user_id === $user->id;
    }

    public function isVisibleTo(User $user): bool
    {
        if ($this->user_id === $user->id) {
            return ! $this->isOpen() || ! $this->isExamined();
        }

        return $user->isStaff() && $user->hasPermission('exams')
            && static::query()->forStaff($user)->whereKey($this->id)->exists();
    }
}
