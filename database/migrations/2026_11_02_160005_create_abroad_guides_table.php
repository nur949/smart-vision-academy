<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abroad_guides', function (Blueprint $t) {
            $t->id();
            $t->string('country');
            $t->string('slug')->unique();
            $t->string('flag')->nullable();
            $t->string('title');
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->json('requirements')->nullable();
            $t->json('exams')->nullable();
            $t->string('salary_text', 500)->nullable();
            $t->json('steps')->nullable();
            $t->json('links')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
        });

        // A pivot instead of a JSON id list so the admin multiselect can sync it and deleted courses drop out.
        Schema::create('abroad_guide_course', function (Blueprint $t) {
            $t->foreignId('abroad_guide_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->primary(['abroad_guide_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abroad_guide_course');
        Schema::dropIfExists('abroad_guides');
    }
};
