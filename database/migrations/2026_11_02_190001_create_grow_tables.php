<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lead_magnets', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->text('description')->nullable();
            $t->string('file')->nullable();
            $t->string('cover')->nullable();
            $t->unsignedInteger('download_count')->default(0);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lead_magnet_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('source')->nullable();
            $t->boolean('consent')->default(false);
            $t->string('ip_hash', 64)->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->timestamps();
            $t->unique(['phone', 'lead_magnet_id']);
            $t->index('created_at');
        });

        Schema::create('popups', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('image')->nullable();
            $t->string('button_text')->nullable();
            $t->string('button_url')->nullable();
            $t->string('coupon_code', 40)->nullable();
            $t->string('trigger', 20)->default('exit_intent');
            $t->unsignedSmallInteger('delay_seconds')->default(10);
            $t->unsignedTinyInteger('scroll_percent')->default(50);
            $t->string('pages', 20)->default('all');
            $t->string('audience', 20)->default('all');
            $t->string('frequency', 20)->default('session');
            $t->dateTime('starts_at')->nullable();
            $t->dateTime('ends_at')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        Schema::create('referral_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('code', 20)->unique();
            $t->timestamps();
        });

        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('referee_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('code', 20);
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->decimal('reward_amount', 10, 2)->default(0);
            $t->string('status', 20)->default('pending');
            $t->timestamp('rewarded_at')->nullable();
            $t->timestamps();
            $t->index(['referrer_id', 'status']);
            $t->index(['referee_id', 'status']);
        });

        Schema::create('enrollment_groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $t->string('code', 12)->unique();
            $t->unsignedTinyInteger('min_size')->default(3);
            $t->decimal('discount_percent', 5, 2)->default(20);
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['owner_id', 'course_id']);
        });

        Schema::create('enrollment_group_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('enrollment_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $t->decimal('discount_amount', 10, 2)->default(0);
            $t->timestamp('credited_at')->nullable();
            $t->timestamps();
            $t->unique(['enrollment_group_id', 'user_id']);
        });

        Schema::create('user_credits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->decimal('amount', 10, 2);
            $t->string('type', 30)->default('adjust');
            $t->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('referral_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['user_id', 'type']);
        });

        Schema::create('enrollment_installments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('sequence');
            $t->decimal('amount', 10, 2);
            $t->date('due_date')->index();
            $t->string('status', 20)->default('unpaid')->index();
            $t->string('payment_method', 30)->nullable();
            $t->string('sender_number', 30)->nullable();
            $t->string('transaction_id', 80)->nullable()->index();
            $t->string('payment_reference', 120)->nullable();
            $t->string('payment_proof')->nullable();
            $t->string('remarks')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['enrollment_id', 'sequence']);
        });

        Schema::create('saved_carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $t->string('session_key', 64)->nullable()->unique();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->json('items');
            $t->timestamp('reminded_at')->nullable();
            $t->timestamps();
            $t->index(['reminded_at', 'updated_at']);
        });

        Schema::table('courses', function (Blueprint $t) {
            $t->boolean('allow_installments')->default(false);
            $t->unsignedTinyInteger('installment_count')->default(2);
        });

        Schema::table('enrollments', function (Blueprint $t) {
            $t->json('pricing')->nullable();
            $t->timestamp('suspended_at')->nullable();
            $t->timestamp('payment_reminded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $t) {
            $t->dropColumn(['pricing', 'suspended_at', 'payment_reminded_at']);
        });
        Schema::table('courses', function (Blueprint $t) {
            $t->dropColumn(['allow_installments', 'installment_count']);
        });
        Schema::dropIfExists('saved_carts');
        Schema::dropIfExists('enrollment_installments');
        Schema::dropIfExists('user_credits');
        Schema::dropIfExists('enrollment_group_members');
        Schema::dropIfExists('enrollment_groups');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_codes');
        Schema::dropIfExists('popups');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('lead_magnets');
    }
};
