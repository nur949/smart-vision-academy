<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Question Bank paper engagement: likes and comments alongside the existing
 * view and download counters, so learners can react to papers the way the
 * reference screens show.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            $t->unsignedInteger('like_count')->default(0)->after('download_count');
            $t->unsignedInteger('comment_count')->default(0)->after('like_count');
        });

        Schema::create('paper_likes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['paper_id', 'user_id']);
        });

        Schema::create('paper_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->boolean('is_approved')->default(true);
            $t->timestamps();
            $t->index(['paper_id', 'is_approved', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paper_comments');
        Schema::dropIfExists('paper_likes');
        Schema::table('papers', fn (Blueprint $t) => $t->dropColumn(['like_count', 'comment_count']));
    }
};
