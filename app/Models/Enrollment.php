<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Enrollment extends Model
{
    /** Lifecycle: pending verification, correction requested, approved (active), completed, expired, rejected. */
    public const STATUSES = [
        'unpaid' => 'Waiting for online payment',
        'pending' => 'Pending verification',
        'correction' => 'Correction requested',
        'approved' => 'Approved',
        'completed' => 'Completed',
        'expired' => 'Expired',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'admission' => 'array', 'amount' => 'decimal:2', 'paid_at' => 'datetime', 'access_starts_at' => 'datetime',
        'access_ends_at' => 'datetime', 'completed_at' => 'datetime', 'verified_at' => 'datetime',
        'pricing' => 'array', 'suspended_at' => 'datetime', 'payment_reminded_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function batch()
    {
        return $this->belongsTo(Batch::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /** Delivery mode chosen at admission (online/offline), kept in the admission form. */
    public function mode(): ?string
    {
        return $this->admission['mode'] ?? $this->course?->mode;
    }

    public function modeLabel(): string
    {
        return ['online' => 'Online', 'offline' => 'Offline', 'hybrid' => 'Online + offline'][$this->mode()] ?? 'Online';
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusLabel(): string
    {
        if ($this->status === 'approved' && $this->isExpired()) {
            return 'Expired';
        }
        if ($this->status === 'approved' && $this->suspended_at) {
            return 'Paused: installment overdue';
        }

        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function isExpired(): bool
    {
        return $this->access_ends_at && $this->access_ends_at->isPast();
    }

    public function grantsAccess(): bool
    {
        return $this->status === 'approved' && ! $this->isExpired() && ! $this->suspended_at;
    }

    /** Student may edit the payment details while pending or after a correction request. */
    public function isEditable(): bool
    {
        return in_array($this->status, ['pending', 'correction'], true);
    }

    public function history()
    {
        return ActivityLog::where('subject_type', self::class)->where('subject_id', $this->id)->latest()->get();
    }

    public function scopeForStaff(Builder $q, User $user): Builder
    {
        return $user->isScopedInstructor() ? $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)) : $q;
    }

    /** Learning progress percentage for this enrollment. */
    public function progress(): int
    {
        $lessonIds = Lesson::visibleFor($this)->pluck('lessons.id');
        if ($lessonIds->isEmpty()) {
            return 0;
        }
        $done = LessonProgress::where('user_id', $this->user_id)->whereIn('lesson_id', $lessonIds)->whereNotNull('completed_at')->count();

        return (int) round($done / $lessonIds->count() * 100);
    }
}
