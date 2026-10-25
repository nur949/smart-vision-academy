<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Question Bank taxonomy gaps (Oct 2026 audit).
 *
 * Academic papers often have an awarding university and a separate examining
 * college, so the paper keeps both. Stage gets an index because the catalogue
 * now filters BCS and other recruitment papers by Preliminary/Written.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            $t->foreignId('examining_institution_id')->nullable()->after('qb_institution_id')
                ->constrained('qb_institutions')->nullOnDelete();
            $t->index('stage');
        });
    }

    public function down(): void
    {
        Schema::table('papers', function (Blueprint $t) {
            $t->dropIndex(['stage']);
            $t->dropConstrainedForeignId('examining_institution_id');
        });
    }
};
