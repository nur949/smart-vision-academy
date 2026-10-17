<?php

use App\Models\Partner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner logos for the home page. Seeded with the payment and delivery
 * services the platform actually uses; institutions are added by the Academy
 * only after a real agreement.
 */
return new class extends Migration
{
    public const ROWS = [
        ['bKash', 'payment', 'bkash', 'https://www.bkash.com'],
        ['Nagad', 'payment', 'nagad', 'https://nagad.com.bd'],
        ['Rocket', 'payment', 'rocket', 'https://www.dutchbanglabank.com/rocket/rocket.html'],
        ['Steadfast Courier', 'delivery', 'steadfast', 'https://steadfast.com.bd'],
        ['Pathao Courier', 'delivery', 'pathao', 'https://pathao.com'],
        ['RedX', 'delivery', 'redx', 'https://redx.com.bd'],
        ['Sundarban Courier Service', 'delivery', 'sundarban', null],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('partners')) {
            Schema::create('partners', function (Blueprint $t) {
                $t->id();
                $t->string('name');
                $t->string('type', 20)->default('institution');
                $t->string('logo')->nullable();
                $t->string('url')->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        self::seed();
    }

    public static function seed(): void
    {
        if (Partner::count() > 0) {
            return;
        }
        foreach (self::ROWS as $i => [$name, $type, $file, $url]) {
            Partner::create(['name' => $name, 'type' => $type, 'logo' => 'uploads/seed/partners/'.$file.'.svg', 'url' => $url, 'sort_order' => $i]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
