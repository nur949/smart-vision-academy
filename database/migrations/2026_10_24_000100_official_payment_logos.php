<?php

use App\Models\PaymentMethod;
use Illuminate\Database\Migrations\Migration;

/**
 * Swaps the placeholder bKash, Nagad and Rocket tiles for the official logos
 * and gives online payment (SSLCommerz) its logo. Logos the Academy uploaded
 * in the admin panel are left alone.
 */
return new class extends Migration
{
    private const OFFICIAL = ['bkash', 'nagad', 'rocket', 'sslcommerz'];

    public function up(): void
    {
        self::fill();
    }

    public static function fill(): void
    {
        foreach (self::OFFICIAL as $code) {
            PaymentMethod::where('code', $code)
                ->where(fn ($q) => $q->whereNull('logo')->orWhere('logo', '')->orWhere('logo', 'uploads/seed/payments/'.$code.'.svg'))
                ->update(['logo' => 'uploads/seed/payments/'.$code.'.png']);
        }
    }

    public function down(): void
    {
        foreach (self::OFFICIAL as $code) {
            PaymentMethod::where('code', $code)->where('logo', 'uploads/seed/payments/'.$code.'.png')
                ->update(['logo' => $code === 'sslcommerz' ? null : 'uploads/seed/payments/'.$code.'.svg']);
        }
    }
};
