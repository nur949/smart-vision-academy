<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingRegistration extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'approved' => 'Approved', 'attended' => 'Attended', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2'];

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
