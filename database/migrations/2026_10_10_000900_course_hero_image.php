<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Optional wide photo behind the course page header (falls back to a photo per category). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            if (! Schema::hasColumn('courses', 'hero_image')) {
                $t->string('hero_image')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('hero_image'));
    }
};
