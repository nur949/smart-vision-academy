<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One online payment attempt (SSLCommerz) for an enrollment or a book order. */
class OnlinePayment extends Model
{
    public const STATUSES = ['initiated' => 'Started', 'paid' => 'Paid', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['response' => 'array', 'paid_at' => 'datetime', 'amount' => 'decimal:2', 'store_amount' => 'decimal:2'];

    public function payable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Short label for admin lists: enrollment or order number. */
    public function getReferenceAttribute(): string
    {
        $p = $this->payable;
        return $p instanceof Enrollment ? (string) $p->enrollment_no : ($p instanceof Order ? (string) $p->order_no : ($p instanceof ExamPurchase ? (string) $p->purchase_no : ($p instanceof EnrollmentInstallment ? $p->enrollment?->enrollment_no.' #'.$p->sequence : ($p instanceof WalletRecharge ? (string) $p->recharge_no : '-'))));
    }
}
