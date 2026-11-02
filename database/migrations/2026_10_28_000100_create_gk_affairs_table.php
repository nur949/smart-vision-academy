<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * GK Affairs: short daily general-knowledge and current-affairs updates the
 * Academy posts from the admin panel, listed under More and surfaced on the
 * home page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gk_affairs', function (Blueprint $t) {
            $t->id();
            $t->date('affair_date')->index();
            $t->string('category', 40)->nullable();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('source')->nullable();
            $t->string('source_url')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->index(['is_active', 'affair_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gk_affairs');
    }
};
