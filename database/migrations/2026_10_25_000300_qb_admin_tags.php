<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Question Bank admin: free tags on questions and the year a question was
 * asked, so subject and year views can work from one question record.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qb_tags', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('slug', 100)->unique();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('question_qb_tag', function (Blueprint $t) {
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->foreignId('qb_tag_id')->constrained('qb_tags')->cascadeOnDelete();
            $t->primary(['question_id', 'qb_tag_id']);
            $t->index('qb_tag_id');
        });

        if (! Schema::hasColumn('questions', 'year')) {
            Schema::table('questions', function (Blueprint $t) {
                $t->unsignedSmallInteger('year')->nullable()->after('fact_date')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('questions', 'year')) {
            Schema::table('questions', function (Blueprint $t) {
                $t->dropIndex(['year']);
                $t->dropColumn('year');
            });
        }
        Schema::dropIfExists('question_qb_tag');
        Schema::dropIfExists('qb_tags');
    }
};
