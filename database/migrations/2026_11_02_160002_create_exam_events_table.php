<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_events', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('authority', 20)->default('bnmc');
            $t->date('exam_date');
            $t->date('exam_end_date')->nullable();
            $t->date('application_deadline')->nullable();
            $t->string('circular_url', 500)->nullable();
            $t->text('notes')->nullable();
            $t->string('status', 20)->default('upcoming');
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['is_active', 'exam_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_events');
    }
};
