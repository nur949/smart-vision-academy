<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Study tools under /tools/study: flashcard decks with per-student spaced
 * repetition, mnemonics, embeddable 3D anatomy models, reference notes
 * (pharmacology, microbiology, pathophysiology) and a personal study planner.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flashcard_decks', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('slug')->unique();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('flashcard_cards', function (Blueprint $t) {
            $t->id();
            $t->foreignId('deck_id')->constrained('flashcard_decks')->cascadeOnDelete();
            $t->text('front');
            $t->text('back');
            $t->text('front_bn')->nullable();
            $t->text('back_bn')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['deck_id', 'is_active', 'sort_order']);
        });

        Schema::create('flashcard_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('card_id')->constrained('flashcard_cards')->cascadeOnDelete();
            $t->decimal('ease', 4, 2)->default(2.5);
            $t->unsignedInteger('interval_days')->default(0);
            $t->unsignedInteger('repetitions')->default(0);
            $t->timestamp('due_at')->nullable();
            $t->string('last_rating', 10)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'card_id']);
            $t->index(['user_id', 'due_at']);
        });

        Schema::create('mnemonics', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('mnemonic', 120);
            $t->text('expansion');
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('tags')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('anatomy_models', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('embed_url', 300);
            $t->string('system', 40)->nullable()->index();
            $t->string('thumbnail')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('study_notes', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('category', 60)->nullable();
            $t->text('summary')->nullable();
            $t->json('body')->nullable();
            $t->json('steps')->nullable();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['kind', 'is_active', 'sort_order']);
        });

        Schema::create('study_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('title', 160);
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedSmallInteger('minutes')->nullable();
            $t->boolean('done')->default(false);
            $t->timestamps();
            $t->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_plans');
        Schema::dropIfExists('study_notes');
        Schema::dropIfExists('anatomy_models');
        Schema::dropIfExists('mnemonics');
        Schema::dropIfExists('flashcard_reviews');
        Schema::dropIfExists('flashcard_cards');
        Schema::dropIfExists('flashcard_decks');
    }
};
