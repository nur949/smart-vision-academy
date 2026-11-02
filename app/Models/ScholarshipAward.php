<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fee waiver earned in a scholarship test, used once on a course admission. */
class ScholarshipAward extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['percent' => 'integer', 'score_percentage' => 'decimal:2', 'expires_at' => 'datetime', 'used_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function exam()
    {
        return $this->belongsTo(Exam::class);
    }

    public function attempt()
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class, 'used_enrollment_id');
    }

    public function scopeUsable(Builder $q): Builder
    {
        return $q->whereNull('used_at')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isUsable(): bool
    {
        return ! $this->used_at && (! $this->expires_at || $this->expires_at->isFuture());
    }

    public function statusLabel(): string
    {
        return $this->used_at ? 'Used' : ($this->isUsable() ? 'Ready to use' : 'Expired');
    }
}
