<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Syllabus explorer: optional chapters that group a subject's question-bank
 * topics (Subject > Chapter > Topic > MCQs). Topics without a chapter still
 * show under the subject, so the explorer works before any chapter is added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('syllabus_chapters', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->json('topics')->nullable();
            $t->unsignedSmallInteger('marks')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['subject_id', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('syllabus_chapters');
    }
};
