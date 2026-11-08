<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A learner's request for an employer or teacher (coaching) account, reviewed by staff. */
class BusinessApplication extends Model
{
    protected $fillable = ['user_id', 'type', 'business_name', 'phone', 'details', 'status', 'staff_note'];

    public const TYPES = [
        'employer' => 'Employer (post jobs)',
        'teacher' => 'Teacher (sell courses or exams)',
        'coaching' => 'Coaching centre (sell courses or exams)',
    ];

    public const STATUSES = [
        'new' => 'New',
        'contacted' => 'Contacted',
        'approved' => 'Approved',
        'rejected' => 'Not approved',
    ];

    public const OPEN = ['new', 'contacted'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    public function statusLabel(): string
    {
        return __(self::STATUSES[$this->status] ?? $this->status);
    }

    public function isEmployer(): bool
    {
        return $this->type === 'employer';
    }
}
