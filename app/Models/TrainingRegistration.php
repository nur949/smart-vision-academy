<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TrainingRegistration extends Model
{
    public const STATUSES = ['pending' => 'Pending verification', 'correction' => 'Correction needed', 'approved' => 'Approved', 'attended' => 'Attended', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'interested' => 'Interest noted'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'certificate_issued_at' => 'datetime'];

    public function training()
    {
        return $this->belongsTo(Training::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
