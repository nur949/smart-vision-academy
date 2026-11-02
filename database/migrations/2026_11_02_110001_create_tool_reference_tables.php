<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Study tools: reference charts (drugs, interactions and one generic table for
 * lab values, vitals, abbreviations, terms, diagnoses, ICD-10, antibiotics,
 * IV compatibility, vaccines, ECG), OSCE checklists and Bangla patient leaflets.
 * Everything is edited from the admin panel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drugs', function (Blueprint $t) {
            $t->id();
            $t->string('generic_name', 150);
            $t->string('slug', 170)->unique();
            $t->string('brand_examples')->nullable();
            $t->string('drug_class', 150)->nullable()->index();
            $t->text('uses')->nullable();
            $t->text('adult_dose')->nullable();
            $t->text('nursing_considerations')->nullable();
            $t->text('side_effects')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'generic_name']);
        });

        Schema::create('drug_interactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('drug_a_id')->constrained('drugs')->cascadeOnDelete();
            $t->foreignId('drug_b_id')->constrained('drugs')->cascadeOnDelete();
            $t->string('severity', 12)->default('moderate');
            $t->text('effect');
            $t->text('nursing_action')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['drug_a_id', 'drug_b_id']);
            $t->index('drug_b_id');
        });

        Schema::create('reference_entries', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 20);
            $t->string('group', 120)->nullable();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->text('value')->nullable();
            $t->text('detail')->nullable();
            $t->text('detail_bn')->nullable();
            $t->text('note')->nullable();
            $t->json('extra')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['kind', 'is_active', 'sort_order']);
            $t->index(['kind', 'title']);
        });

        Schema::create('osce_checklists', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category', 120)->nullable();
            $t->text('description')->nullable();
            $t->json('steps')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });

        Schema::create('education_leaflets', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_en')->nullable();
            $t->string('slug')->unique();
            $t->text('summary')->nullable();
            $t->longText('body')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education_leaflets');
        Schema::dropIfExists('osce_checklists');
        Schema::dropIfExists('reference_entries');
        Schema::dropIfExists('drug_interactions');
        Schema::dropIfExists('drugs');
    }
};
