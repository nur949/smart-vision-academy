<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $table) {
            $table->string('kind', 20)->default('standard')->after('category')->index();
            $table->string('tier', 10)->default('free')->after('kind')->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('daily_mcq_alerts')->default(false)->after('locale');
        });

        Schema::create('exam_packs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('discount_price', 10, 2)->nullable();
            $table->unsignedSmallInteger('validity_days')->default(180);
            $table->string('cover')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('exam_pack_exam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_pack_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->unique(['exam_pack_id', 'exam_id']);
            $table->index('exam_id');
        });

        Schema::create('exam_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_no', 30)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);
            $table->foreignId('exam_pack_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->unsignedSmallInteger('days');
            $table->string('status', 20)->default('pending')->index();
            $table->string('payment_method', 30)->nullable();
            $table->string('sender_number', 30)->nullable();
            $table->string('transaction_id', 80)->nullable()->index();
            $table->string('payment_proof')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('admin_note', 500)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'kind', 'status']);
        });

        Schema::create('exam_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_purchase_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('active');
            $table->string('payment_reference', 100)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status', 'ends_at']);
        });

        Schema::create('daily_mcq_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('score')->default(0);
            $table->unsignedTinyInteger('total')->default(0);
            $table->json('answers')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']);
            $table->index('date');
        });

        Schema::create('scholarship_awards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('percent');
            $table->decimal('score_percentage', 5, 2)->default(0);
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 20)->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('used_enrollment_id')->nullable()->constrained('enrollments')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'exam_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scholarship_awards');
        Schema::dropIfExists('daily_mcq_results');
        Schema::dropIfExists('exam_subscriptions');
        Schema::dropIfExists('exam_purchases');
        Schema::dropIfExists('exam_pack_exam');
        Schema::dropIfExists('exam_packs');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('daily_mcq_alerts'));
        Schema::table('exams', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropIndex(['tier']);
            $table->dropColumn(['kind', 'tier']);
        });
    }
};
