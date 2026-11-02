<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Monthly honorarium owed to or paid to an instructor. */
class TeacherPayout extends Model
{
    public const STATUSES = ['pending' => 'Pending', 'paid' => 'Paid'];

    public const METHODS = ['cash' => 'Cash', 'bank' => 'Bank transfer', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'];

    protected $guarded = ['id'];

    protected $casts = ['month' => 'date', 'amount' => 'decimal:2', 'paid_at' => 'datetime'];

    protected static function booted(): void
    {
        static::saving(function (TeacherPayout $payout) {
            if ($payout->month) {
                $payout->month = $payout->month->copy()->startOfMonth();
            }
            if ($payout->status === 'paid' && ! $payout->paid_at) {
                $payout->paid_at = now();
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function monthLabel(): string
    {
        return $this->month ? local_date($this->month, 'F Y') : '';
    }
}
