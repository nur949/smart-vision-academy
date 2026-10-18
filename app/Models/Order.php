<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'processing' => 'Processing', 'shipped' => 'Shipped',
        'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'returned' => 'Returned',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Unpaid', 'submitted' => 'Payment submitted', 'verified' => 'Paid (verified)', 'failed' => 'Payment failed', 'refunded' => 'Refunded',
    ];

    public const ZONES = ['inside' => 'Inside Dhaka', 'outside' => 'Outside Dhaka'];

    protected $guarded = ['id'];

    protected $casts = [
        'subtotal' => 'decimal:2', 'delivery_charge' => 'decimal:2', 'discount' => 'decimal:2', 'total' => 'decimal:2',
        'stock_deducted' => 'boolean', 'shipped_at' => 'datetime', 'delivered_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function paymentLabel(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function paymentMethodName(): string
    {
        return match ($this->payment_method) {
            'cod' => __('Cash on delivery'),
            'included' => __('Included with course'),
            default => PaymentMethod::where('code', $this->payment_method)->value('name') ?? strtoupper($this->payment_method),
        };
    }

    public function history()
    {
        return ActivityLog::where('subject_type', self::class)->where('subject_id', $this->id)->latest()->get();
    }

    /** Status steps for the tracking view. */
    public function steps(): array
    {
        $flow = ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
        $at = array_search($this->status, $flow, true);
        return collect($flow)->map(fn ($s, $i) => [
            'key' => $s, 'label' => self::STATUSES[$s], 'done' => $at !== false && $i <= $at,
        ])->all();
    }

    /** Take ordered quantities out of stock once (on confirm), with a row lock so concurrent orders cannot oversell. */
    public function deductStock(): void
    {
        DB::transaction(function () {
            $locked = static::whereKey($this->id)->lockForUpdate()->first();
            if (! $locked || $locked->stock_deducted) {
                return;
            }
            foreach ($this->items as $item) {
                $book = $item->book()->lockForUpdate()->first();
                if (! $book) {
                    continue;
                }
                // Never drive stock negative unless the book accepts pre-orders (backorder).
                $deduct = $book->allow_preorder ? $item->quantity : min($item->quantity, max(0, (int) $book->stock));
                if ($deduct !== 0) {
                    $book->adjustStock(-$deduct, 'order', $this->id, 'Order '.$this->order_no);
                }
                $book->increment('sold_count', $item->quantity);
            }
            $this->forceFill(['stock_deducted' => true])->save();
        });
    }

    /** Put quantities back when a confirmed order is cancelled or returned. */
    public function restoreStock(): void
    {
        if (! $this->stock_deducted) {
            return;
        }
        foreach ($this->items as $item) {
            $item->book?->adjustStock($item->quantity, $this->status === 'returned' ? 'return' : 'cancel', $this->id, 'Order '.$this->order_no);
        }
        $this->forceFill(['stock_deducted' => false])->save();
    }
}
