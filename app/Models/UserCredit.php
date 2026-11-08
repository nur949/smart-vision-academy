<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Credit ledger: positive rows add credit, negative rows spend it. The balance is the sum. */
class UserCredit extends Model
{
    public const TYPES = [
        'referral_reward' => 'Referral reward', 'group_discount' => 'Group discount', 'redeem' => 'Used on a course fee',
        'refund' => 'Returned (application not approved)', 'adjust' => 'Adjusted by staff',
        'recharge' => 'Wallet recharge', 'withdraw' => 'Withdrawal', 'withdraw_return' => 'Withdrawal returned',
    ];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (self $c) {
            $c->type = $c->type ?: 'adjust';
            $c->created_by ??= auth()->id();
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function balance(int $userId): float
    {
        return round((float) self::where('user_id', $userId)->sum('amount'), 2);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }
}
