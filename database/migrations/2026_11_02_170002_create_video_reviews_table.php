<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Short video reviews from students: an uploaded clip or a YouTube / Facebook link. Public after approval. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('video_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('batch', 120)->nullable();
            $t->string('exam', 40)->nullable()->index();
            $t->string('video_path')->nullable();
            $t->string('video_url')->nullable();
            $t->string('poster')->nullable();
            $t->string('quote', 300)->nullable();
            $t->boolean('is_approved')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_approved', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('video_reviews');
    }
};
