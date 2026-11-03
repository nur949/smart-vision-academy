<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A learner's saved job and their own record of where the application stands (not employer-confirmed). */
class JobSave extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = [
        'interested' => 'Interested',
        'applied' => 'Applied',
        'interview' => 'Interview',
        'selected' => 'Selected',
        'not_selected' => 'Not selected',
    ];

    protected $casts = ['applied_on' => 'date', 'interview_on' => 'date', 'remind' => 'boolean', 'reminded_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function job()
    {
        return $this->belongsTo(JobPost::class, 'job_post_id');
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }
}
