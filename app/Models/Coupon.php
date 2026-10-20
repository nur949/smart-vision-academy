<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'expires_at' => 'datetime', 'value' => 'decimal:2', 'min_amount' => 'decimal:2'];

    /** Discount for a subtotal, or an error message string. */
    public function discountFor(float $subtotal): float|string
    {
        if (! $this->is_active || ($this->expires_at && $this->expires_at->isPast())) {
            return __('This coupon has expired.');
        }
        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return __('This coupon has reached its usage limit.');
        }
        if ($this->min_amount && $subtotal < (float) $this->min_amount) {
            return __('This coupon needs a minimum order of :amount.', ['amount' => money($this->min_amount)]);
        }
        $d = $this->type === 'percent' ? $subtotal * (float) $this->value / 100 : (float) $this->value;
        return round(min($d, $subtotal), 2);
    }
}
