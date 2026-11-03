<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Employer portal: hospitals, NGOs and agencies register, are verified by the
 * Academy, and post jobs that go live after approval. Posting is free until the
 * admin turns on paid posting; then a post uses a credit bought as a package.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('company_name');
            $t->string('slug')->unique();
            $t->string('type', 30)->default('hospital');
            $t->string('logo')->nullable();
            $t->text('about')->nullable();
            $t->string('website')->nullable();
            $t->string('address')->nullable();
            $t->string('district', 80)->nullable();
            $t->string('country', 80)->default('Bangladesh');
            $t->string('contact_name');
            $t->string('contact_designation')->nullable();
            $t->string('contact_phone', 20);
            $t->string('contact_email')->nullable();
            $t->string('registration_no', 100)->nullable();
            $t->string('document')->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->timestamp('verified_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->unsignedInteger('post_credits')->default(0);
            $t->unsignedInteger('featured_credits')->default(0);
            $t->date('credits_expire_on')->nullable();
            $t->timestamps();
        });

        Schema::table('job_posts', function (Blueprint $t) {
            $t->foreignId('employer_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $t->text('review_note')->nullable()->after('status');
            $t->boolean('credit_used')->default(false)->after('review_note');
        });

        Schema::create('employer_packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->text('description')->nullable();
            $t->decimal('price', 10, 2);
            $t->unsignedInteger('post_credits');
            $t->unsignedInteger('featured_credits')->default(0);
            $t->unsignedInteger('validity_days')->default(90);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('employer_orders', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->nullable()->unique();
            $t->foreignId('employer_id')->constrained()->cascadeOnDelete();
            $t->foreignId('employer_package_id')->nullable()->constrained()->nullOnDelete();
            $t->string('package_name');
            $t->decimal('amount', 10, 2);
            $t->unsignedInteger('post_credits');
            $t->unsignedInteger('featured_credits')->default(0);
            $t->unsignedInteger('validity_days');
            $t->string('payment_method', 30);
            $t->string('sender_number', 20)->nullable();
            $t->string('transaction_id', 60)->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->timestamp('credited_at')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('admin_note')->nullable();
            $t->timestamps();
            $t->unique(['payment_method', 'transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_orders');
        Schema::dropIfExists('employer_packages');
        Schema::table('job_posts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('employer_id');
            $t->dropColumn(['review_note', 'credit_used']);
        });
        Schema::dropIfExists('employers');
    }
};
