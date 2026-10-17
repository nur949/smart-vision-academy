<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Online payments through SSLCommerz (bKash, Nagad, Rocket, cards, net
 * banking on one hosted page). One row per payment attempt; the course
 * enrollment or book order it pays for is the "payable".
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('online_payments')) {
            Schema::create('online_payments', function (Blueprint $t) {
                $t->id();
                $t->string('tran_id', 40)->unique();
                $t->string('gateway', 20)->default('sslcommerz');
                $t->morphs('payable');
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->decimal('amount', 10, 2);
                $t->string('currency', 3)->default('BDT');
                $t->string('status', 20)->default('initiated')->index(); // initiated | paid | failed | cancelled
                $t->string('session_key', 100)->nullable();
                $t->string('val_id', 100)->nullable();
                $t->string('bank_tran_id', 100)->nullable();
                $t->string('card_type', 60)->nullable();
                $t->decimal('store_amount', 10, 2)->nullable();
                $t->json('response')->nullable();
                $t->dateTime('paid_at')->nullable();
                $t->timestamps();
            });
        }
        self::seed();
    }

    public static function seed(): void
    {
        if (! Schema::hasTable('payment_methods') || DB::table('payment_methods')->where('code', 'sslcommerz')->exists()) {
            return;
        }
        DB::table('payment_methods')->insert([
            'code' => 'sslcommerz', 'name' => 'অনলাইন পেমেন্ট', 'account_type' => 'বিকাশ, নগদ, রকেট বা কার্ড',
            'instructions' => 'পরের ধাপে SSLCommerz-এর নিরাপদ পেমেন্ট পেজ খুলবে। সেখানে বিকাশ, নগদ, রকেট বা ব্যাংক কার্ড দিয়ে পে করো। পেমেন্ট সফল হলে সাথে সাথে নিশ্চিত হয়ে যাবে।',
            'needs_transaction' => false, 'for_courses' => true, 'for_books' => true, 'for_training' => false,
            'sort_order' => -10, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('online_payments');
    }
};
