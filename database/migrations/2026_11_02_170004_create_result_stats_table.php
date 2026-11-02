<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Year-wise exam results published by the Academy for the "Our success in numbers" page. No seed data. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_stats', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->string('exam', 40);
            $t->unsignedInteger('appeared');
            $t->unsignedInteger('passed');
            $t->unsignedInteger('govt_job_count')->nullable();
            $t->unsignedInteger('merit_top10')->nullable();
            $t->string('note', 300)->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['year', 'exam']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_stats');
    }
};
