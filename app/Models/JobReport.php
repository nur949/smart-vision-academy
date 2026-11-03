<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JobReport extends Model
{
    protected $guarded = ['id'];

    public const REASONS = [
        'broken_link' => 'The application link does not work',
        'wrong_deadline' => 'The deadline is wrong or was extended',
        'closed' => 'The vacancy is closed or cancelled',
        'wrong_info' => 'Other details are wrong',
        'other' => 'Something else',
    ];

    public const STATUSES = ['open' => 'Open', 'resolved' => 'Resolved', 'dismissed' => 'Dismissed'];

    public function job()
    {
        return $this->belongsTo(JobPost::class, 'job_post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
