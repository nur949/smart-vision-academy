<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Referral extends Model
{
    public const STATUSES = ['pending' => 'Waiting for approval', 'rewarded' => 'Rewarded', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['discount_amount' => 'decimal:2', 'reward_amount' => 'decimal:2', 'rewarded_at' => 'datetime'];

    public function referrer()
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referee()
    {
        return $this->belongsTo(User::class, 'referee_id');
    }

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}
