<?php

namespace App\Models;

use App\Models\Concerns\HasActive;
use Illuminate\Database\Eloquent\Model;

class PaymentMethod extends Model
{
    use HasActive;

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean', 'needs_transaction' => 'boolean',
        'for_courses' => 'boolean', 'for_books' => 'boolean', 'for_training' => 'boolean',
    ];

    /** Active methods for a flow: courses, books or training. */
    public static function for(string $flow)
    {
        $all = self::active()->where('for_'.$flow, true)->ordered()->get();
        return \App\Services\SslCommerz::enabled() ? $all : $all->reject(fn ($m) => $m->code === 'sslcommerz')->values();
    }
}
