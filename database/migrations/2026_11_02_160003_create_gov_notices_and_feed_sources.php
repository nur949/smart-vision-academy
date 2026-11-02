<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feed_sources', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('source', 20)->default('other');
            $t->string('type', 10)->default('rss');
            $t->string('url', 500);
            $t->string('link_pattern')->nullable();
            $t->boolean('auto_publish')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamp('last_fetched_at')->nullable();
            $t->string('last_error', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('gov_notices', function (Blueprint $t) {
            $t->id();
            $t->string('source', 20)->default('other');
            $t->string('title', 300);
            $t->string('url', 500);
            // sha1 of the URL: a unique index on the full 500-char URL is too wide for utf8mb4.
            $t->char('url_hash', 40)->unique();
            $t->date('published_on')->nullable();
            $t->foreignId('feed_source_id')->nullable()->constrained('feed_sources')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['is_active', 'published_on']);
            $t->index('source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gov_notices');
        Schema::dropIfExists('feed_sources');
    }
};
