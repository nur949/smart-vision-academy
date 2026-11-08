<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Favourites: courses, books, question bank papers, free resources and posts a
 * learner keeps for later. Separate from question-bank bookmarks, which mark
 * single questions.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favourites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->morphs('favouritable');
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'favouritable_type', 'favouritable_id'], 'favourites_user_item_unique');
            $t->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favourites');
    }
};
