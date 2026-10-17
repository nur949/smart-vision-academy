<?php

use App\Models\PaymentMethod;
use Illuminate\Database\Migrations\Migration;

/**
 * Default logo tiles for the footer "Pay with" strip. Only fills methods that
 * have no logo yet; the Academy can upload official logos in the admin panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        self::fill();
    }

    public static function fill(): void
    {
        foreach (['bkash', 'nagad', 'rocket', 'bank'] as $code) {
            PaymentMethod::where('code', $code)->where(fn ($q) => $q->whereNull('logo')->orWhere('logo', ''))
                ->update(['logo' => 'uploads/seed/payments/'.$code.'.svg']);
        }
    }

    public function down(): void
    {
        PaymentMethod::where('logo', 'like', 'uploads/seed/payments/%')->update(['logo' => null]);
    }
};
