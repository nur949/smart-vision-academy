<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Student-owned study records: nursing care plans built with the care plan
 * builder and dated clinical rotation diary entries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('care_plans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('title', 200);
            $t->string('patient_summary', 255)->nullable();
            $t->foreignId('diagnosis_entry_id')->nullable()->constrained('reference_entries')->nullOnDelete();
            $t->text('assessment')->nullable();
            $t->text('diagnosis')->nullable();
            $t->text('goals')->nullable();
            $t->text('interventions')->nullable();
            $t->text('rationale')->nullable();
            $t->text('evaluation')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'updated_at']);
        });

        Schema::create('rotation_diary_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('entry_date');
            $t->string('hospital', 160)->nullable();
            $t->string('ward', 120)->nullable();
            $t->string('shift', 12)->nullable();
            $t->text('activities');
            $t->text('skills')->nullable();
            $t->text('reflection')->nullable();
            $t->string('supervisor', 120)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rotation_diary_entries');
        Schema::dropIfExists('care_plans');
    }
};
