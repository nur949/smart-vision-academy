<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * OSCE circuits (4 to 8 stations), candidate attempts and one row per station
 * of an attempt. Each attempt station keeps a snapshot of the station as it was
 * at the start, so later edits to a checklist never change an old result.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('osce_exams', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('mode', 12)->default('practice');
            $t->string('access', 12)->default('free');
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('reading_seconds')->nullable();
            $t->unsignedTinyInteger('pass_percent')->default(60);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('osce_exam_station', function (Blueprint $t) {
            $t->id();
            $t->foreignId('osce_exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('osce_checklist_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->unique(['osce_exam_id', 'osce_checklist_id']);
        });

        Schema::create('osce_attempts', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->foreignId('osce_exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('examiner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('mode', 12);
            $t->string('status', 12)->default('in_progress');
            $t->unsignedTinyInteger('current_position')->default(1);
            $t->decimal('score', 8, 2)->default(0);
            $t->decimal('total', 8, 2)->default(0);
            $t->decimal('percentage', 5, 2)->default(0);
            $t->boolean('passed')->default(false);
            $t->unsignedTinyInteger('stations_passed')->default(0);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'status']);
            $t->index(['osce_exam_id', 'status']);
            $t->index(['examiner_id', 'status']);
        });

        Schema::create('osce_attempt_stations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('osce_attempt_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->foreignId('osce_checklist_id')->nullable()->constrained()->nullOnDelete();
            $t->json('station');
            $t->string('phase', 12)->default('waiting');
            $t->timestamp('reading_ends_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamp('marked_at')->nullable();
            $t->boolean('timed_out')->default(false);
            $t->json('marks')->nullable();
            $t->unsignedTinyInteger('global_rating')->nullable();
            $t->text('comment')->nullable();
            $t->decimal('score', 6, 2)->default(0);
            $t->decimal('total', 6, 2)->default(0);
            $t->decimal('percentage', 5, 2)->default(0);
            $t->boolean('passed')->default(false);
            $t->timestamps();
            $t->unique(['osce_attempt_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('osce_attempt_stations');
        Schema::dropIfExists('osce_attempts');
        Schema::dropIfExists('osce_exam_station');
        Schema::dropIfExists('osce_exams');
    }
};
