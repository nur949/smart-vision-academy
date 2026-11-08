<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-Question Builder: each learner's question basket (one row per picked question, kept in the
 * order it was added) and the question papers they build from it. A saved paper keeps its own
 * question list in the order added, so later basket changes never alter it; a shuffled paper
 * stores the seed of its order, so it prints the same way every time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eqb_basket_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'question_id']);
        });

        Schema::create('eqb_papers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->string('exam_line', 200)->nullable();
            $t->unsignedSmallInteger('duration_minutes')->nullable();
            $t->decimal('marks_per_question', 5, 2)->default(1);
            $t->text('instructions')->nullable();
            $t->string('question_order', 10)->default('added');
            $t->unsignedInteger('shuffle_seed')->nullable();
            $t->boolean('two_columns')->default(false);
            $t->boolean('include_answers')->default(false);
            $t->boolean('include_explanations')->default(false);
            $t->json('question_ids');
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eqb_papers');
        Schema::dropIfExists('eqb_basket_items');
    }
};
