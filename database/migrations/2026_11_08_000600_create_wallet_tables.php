<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wallet top-ups and referral cash-outs (App\Services\Wallet). Money itself stays in
 * user_credits; these tables only track the request and its verification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_recharges', function (Blueprint $t) {
            $t->id();
            $t->string('recharge_no', 30)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('status', 20)->default('pending');
            $t->string('payment_method', 30);
            $t->string('sender_number', 30)->nullable();
            $t->string('transaction_id', 80)->nullable()->index();
            $t->string('payment_proof')->nullable();
            $t->string('payment_reference', 120)->nullable();
            $t->foreignId('user_credit_id')->nullable()->unique()->constrained()->nullOnDelete();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('admin_note', 500)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
            $t->index(['status', 'created_at']);
        });

        Schema::create('wallet_withdrawals', function (Blueprint $t) {
            $t->id();
            $t->string('withdrawal_no', 30)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('method', 20);
            $t->string('account_number', 20);
            $t->string('status', 20)->default('pending');
            $t->foreignId('hold_credit_id')->nullable()->constrained('user_credits')->nullOnDelete();
            $t->foreignId('return_credit_id')->nullable()->constrained('user_credits')->nullOnDelete();
            $t->string('transaction_ref', 80)->nullable();
            $t->string('admin_note', 500)->nullable();
            $t->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
            $t->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_withdrawals');
        Schema::dropIfExists('wallet_recharges');
    }
};
