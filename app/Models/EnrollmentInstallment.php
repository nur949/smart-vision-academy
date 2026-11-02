<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnrollmentInstallment extends Model
{
    public const STATUSES = ['unpaid' => 'Unpaid', 'pending' => 'Pending verification', 'paid' => 'Paid', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'due_date' => 'date', 'paid_at' => 'datetime', 'reminded_at' => 'datetime'];

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** SslCommerz reads the payer from the payable. */
    public function getUserIdAttribute(): ?int
    {
        return $this->enrollment?->user_id;
    }

    public function isOverdue(): bool
    {
        return $this->status === 'unpaid' && $this->due_date->copy()->endOfDay()->isPast();
    }

    /** Later installments are paid from the dashboard; the first one goes with the admission form. */
    public function canPay(): bool
    {
        return $this->status === 'unpaid' && $this->sequence > 1
            && in_array($this->enrollment?->status, ['approved', 'completed'], true);
    }
}
