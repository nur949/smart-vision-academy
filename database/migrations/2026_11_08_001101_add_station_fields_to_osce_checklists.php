<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An OSCE checklist doubles as an exam station. The old one-line "steps" stay
 * as they are; "items" adds marks per item and wins when it is filled in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('osce_checklists', function (Blueprint $t) {
            $t->string('station_type', 30)->default('procedure')->after('category');
            $t->text('candidate_instructions')->nullable()->after('description');
            $t->text('examiner_scenario')->nullable()->after('candidate_instructions');
            $t->unsignedTinyInteger('duration_minutes')->default(10)->after('examiner_scenario');
            $t->json('items')->nullable()->after('steps');
            $t->unsignedTinyInteger('rating_max')->default(5)->after('items');
            $t->unsignedTinyInteger('pass_percent')->default(60)->after('rating_max');
            $t->index(['station_type', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('osce_checklists', function (Blueprint $t) {
            $t->dropIndex(['station_type', 'is_active']);
            $t->dropColumn(['station_type', 'candidate_instructions', 'examiner_scenario', 'duration_minutes', 'items', 'rating_max', 'pass_percent']);
        });
    }
};
