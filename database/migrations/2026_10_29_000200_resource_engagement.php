<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Free resource engagement: likes and comments next to the existing view and
 * download counters, mirroring Question Bank paper engagement.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('resources', function (Blueprint $t) {
            $t->unsignedInteger('like_count')->default(0)->after('download_count');
            $t->unsignedInteger('comment_count')->default(0)->after('like_count');
        });

        Schema::create('resource_likes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['resource_id', 'user_id']);
        });

        Schema::create('resource_comments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->boolean('is_approved')->default(true);
            $t->timestamps();
            $t->index(['resource_id', 'is_approved', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resource_comments');
        Schema::dropIfExists('resource_likes');
        Schema::table('resources', fn (Blueprint $t) => $t->dropColumn(['like_count', 'comment_count']));
    }
};
