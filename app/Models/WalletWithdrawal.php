<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A cash-out of referral earnings. The amount is held in the ledger from the moment it is requested. */
class WalletWithdrawal extends Model
{
    public const STATUSES = ['pending' => 'Waiting for payment', 'paid' => 'Paid', 'rejected' => 'Rejected'];

    public const METHODS = ['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];

    protected $fillable = [
        'withdrawal_no', 'user_id', 'amount', 'method', 'account_number', 'status', 'hold_credit_id',
        'return_credit_id', 'transaction_ref', 'admin_note', 'decided_by', 'decided_at',
    ];

    protected $casts = ['amount' => 'decimal:2', 'decided_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function decider()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? (string) $this->method;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
