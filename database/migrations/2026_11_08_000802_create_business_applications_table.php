<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Requests from learners who want a partner account: an employer account for
 * job posting, or a teacher account for selling courses and exams. Staff review
 * each one and set the account up by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20);
            $t->string('business_name', 150);
            $t->string('phone', 20);
            $t->text('details');
            $t->string('status', 20)->default('new');
            $t->text('staff_note')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
            $t->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_applications');
    }
};
