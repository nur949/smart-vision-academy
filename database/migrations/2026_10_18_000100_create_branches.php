<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Branches (campuses) from the Oct 2026 Coaching/LMS feedback: offline learners
 * are assigned to a branch, batches belong to a branch, and the combined
 * leaderboard can be filtered by branch. Seeded with a renamable default.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('slug')->unique();
            $t->string('phone', 30)->nullable();
            $t->string('address')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        foreach (['batches', 'enrollments', 'users'] as $table) {
            if (Schema::hasColumn($table, 'branch_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('branch_id')->nullable()->after('id')->constrained('branches')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['batches', 'enrollments', 'users'] as $table) {
            if (Schema::hasColumn($table, 'branch_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropConstrainedForeignId('branch_id');
                });
            }
        }
        Schema::dropIfExists('branches');
    }
};
