<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ExamSubscription extends Model
{
    public const STATUSES = ['active' => 'Active', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function purchase()
    {
        return $this->belongsTo(ExamPurchase::class, 'exam_purchase_id');
    }

    public function scopeCurrent(Builder $q): Builder
    {
        return $q->where('status', 'active')->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function isCurrent(): bool
    {
        return $this->status === 'active' && $this->starts_at->isPast() && $this->ends_at->isFuture();
    }
}
