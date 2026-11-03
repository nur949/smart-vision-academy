<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An application to one of the Academy's own vacancies. The CV lives on the private disk. */
class JobApplication extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['cv_path'];

    public const STATUSES = [
        'draft' => 'Draft',
        'submitted' => 'Submitted',
        'reviewing' => 'Under review',
        'shortlisted' => 'Shortlisted',
        'not_shortlisted' => 'Not shortlisted',
        'appointed' => 'Appointed',
        'withdrawn' => 'Withdrawn',
    ];

    protected $casts = ['experience_years' => 'decimal:1', 'submitted_at' => 'datetime', 'cv_deleted_at' => 'datetime', 'history' => 'array'];

    protected static function booted(): void
    {
        // Every status change is kept with who made it and when.
        static::updating(function (self $app) {
            if ($app->isDirty('status')) {
                $history = $app->history ?? [];
                $history[] = ['from' => $app->getOriginal('status'), 'to' => $app->status, 'by' => auth()->user()?->name ?? 'System', 'at' => now()->toDateTimeString()];
                $app->history = $history;
            }
        });
    }

    public function job()
    {
        return $this->belongsTo(JobPost::class, 'job_post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function isSubmitted(): bool
    {
        return $this->status !== 'draft';
    }
}
