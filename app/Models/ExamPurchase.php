<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A paid test pack or a month of subscription, bought online or by manual MFS transfer. */
class ExamPurchase extends Model
{
    public const KINDS = ['pack' => 'Test pack', 'subscription' => 'Smart Vision Pro'];

    public const STATUSES = ['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'cancelled' => 'Cancelled'];

    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'paid_at' => 'datetime', 'expires_at' => 'datetime', 'days' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pack()
    {
        return $this->belongsTo(ExamPack::class, 'exam_pack_id');
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function subscription()
    {
        return $this->hasOne(ExamSubscription::class);
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isOnline(): bool
    {
        return $this->payment_method === 'sslcommerz';
    }

    public function itemLabel(): string
    {
        return $this->kind === 'pack' ? ($this->pack?->displayTitle() ?? __('Test pack')) : __('Smart Vision Pro, :n days', ['n' => num((int) $this->days)]);
    }

    /** Pack purchases that still give access. */
    public function scopeActivePacks(Builder $q): Builder
    {
        return $q->where('kind', 'pack')->where('status', 'paid')->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /** Manual transfers waiting for an admin (online payments confirm themselves). */
    public function scopeAwaitingVerification(Builder $q): Builder
    {
        return $q->where('status', 'pending')->whereNotNull('transaction_id');
    }
}
