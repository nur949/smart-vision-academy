<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A request to add money to the credit wallet. Credit is written only when the payment is verified. */
class WalletRecharge extends Model
{
    public const STATUSES = ['pending' => 'Waiting for verification', 'paid' => 'Added to wallet', 'failed' => 'Not verified', 'cancelled' => 'Not finished'];

    protected $fillable = [
        'recharge_no', 'user_id', 'amount', 'status', 'payment_method', 'sender_number', 'transaction_id',
        'payment_proof', 'payment_reference', 'user_credit_id', 'paid_at', 'verified_by', 'admin_note',
    ];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOnline(): bool
    {
        return $this->payment_method === 'sslcommerz';
    }

    public function statusLabel(): string
    {
        if ($this->status === 'pending' && $this->isOnline()) {
            return 'Waiting for payment';
        }

        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
