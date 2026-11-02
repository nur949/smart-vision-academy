<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student engagement: badges, course completion certificates, the daily
 * question, study days for streaks and timestamped lesson notes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('badges', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('description')->nullable();
            $t->string('icon', 40)->default('award');
            $t->string('rule', 40)->index();
            $t->unsignedInteger('threshold')->default(1);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('user_badges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('badge_id')->constrained()->cascadeOnDelete();
            $t->timestamp('earned_at');
            $t->json('context')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'badge_id']);
        });

        Schema::create('course_certificates', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->unique();
            $t->foreignId('enrollment_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->decimal('exam_average', 5, 2)->nullable();
            $t->timestamp('issued_at');
            $t->timestamps();
        });

        Schema::create('daily_question_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('chosen');
            $t->boolean('correct')->default(false);
            $t->timestamps();
            $t->unique(['user_id', 'date']);
            $t->index(['date', 'correct']);
        });

        Schema::create('study_days', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'date']);
        });

        Schema::create('lesson_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10)->default('note');
            $t->unsignedInteger('at_seconds')->nullable();
            $t->text('body')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_notes');
        Schema::dropIfExists('study_days');
        Schema::dropIfExists('daily_question_answers');
        Schema::dropIfExists('course_certificates');
        Schema::dropIfExists('user_badges');
        Schema::dropIfExists('badges');
    }
};
