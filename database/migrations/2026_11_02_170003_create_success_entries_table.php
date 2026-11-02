<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Success gallery: students who passed a licensing, admission or recruitment
 * exam. Rows come from the admin or from the student's own "Share your result"
 * form (pending until approved, is_active = false).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('success_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('display_mode', 20)->default('full');
            $t->string('photo')->nullable();
            $t->string('batch', 120)->nullable();
            $t->string('exam', 40);
            $t->string('result', 160);
            $t->unsignedInteger('merit_position')->nullable();
            $t->unsignedSmallInteger('year');
            $t->text('quote')->nullable();
            $t->string('current_position', 160)->nullable();
            $t->string('current_institution', 160)->nullable();
            $t->string('country', 80)->nullable();
            $t->timestamp('consent_at')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_active', 'year']);
            $t->index(['is_active', 'exam']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('success_entries');
    }
};
