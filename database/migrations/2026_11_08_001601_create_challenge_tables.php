<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 1 vs 1 MCQ challenges. The question set is fixed when the challenge is made
 * (with the correct option copied, so a later edit cannot judge the two players
 * differently); each player gets one row with a server deadline, and one answer
 * row per question.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('challenges', function (Blueprint $t) {
            $t->id();
            $t->string('code', 12)->unique();
            $t->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('opponent_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('mode', 10);
            $t->string('invite_token', 40)->nullable()->unique();
            $t->string('source', 10);
            $t->foreignId('paper_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('topic', 191)->nullable();
            $t->unsignedTinyInteger('question_count');
            $t->unsignedSmallInteger('time_limit_seconds');
            $t->string('status', 12)->default('waiting');
            $t->foreignId('winner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('is_draw')->default(false);
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
            $t->index(['creator_id', 'status']);
            $t->index(['opponent_id', 'status']);
            $t->index(['mode', 'status', 'expires_at']);
            $t->index(['status', 'expires_at']);
        });

        Schema::create('challenge_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('correct_option');
            $t->unique(['challenge_id', 'position']);
            $t->unique(['challenge_id', 'question_id']);
        });

        Schema::create('challenge_players', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 10);
            $t->unsignedTinyInteger('position')->default(1);
            $t->timestamp('started_at')->nullable();
            $t->timestamp('deadline_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->unsignedTinyInteger('correct')->default(0);
            $t->unsignedTinyInteger('wrong')->default(0);
            $t->unsignedTinyInteger('unanswered')->default(0);
            $t->unsignedInteger('time_ms')->nullable();
            $t->timestamps();
            $t->unique(['challenge_id', 'user_id']);
            $t->unique(['challenge_id', 'role']);
            $t->index(['user_id', 'finished_at']);
        });

        Schema::create('challenge_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('challenge_player_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('position');
            $t->unsignedTinyInteger('selected_option')->nullable();
            $t->boolean('is_correct')->default(false);
            $t->timestamp('answered_at');
            $t->unique(['challenge_player_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_answers');
        Schema::dropIfExists('challenge_players');
        Schema::dropIfExists('challenge_questions');
        Schema::dropIfExists('challenges');
    }
};
