<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Course reviews: a "Verified student" flag stored at save time and the
 * reviewer's choice of how their name appears in public.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('course_reviews', function (Blueprint $t) {
            $t->boolean('is_verified')->default(false)->after('body');
            $t->string('display_mode', 20)->default('full')->after('is_verified');
            $t->index(['course_id', 'is_approved', 'rating']);
        });

        // Existing reviews could only be written by enrolled students, so mark the ones we can prove.
        DB::table('course_reviews')->whereNotNull('user_id')->whereExists(function ($q) {
            $q->select(DB::raw(1))->from('enrollments')
                ->whereColumn('enrollments.user_id', 'course_reviews.user_id')
                ->whereColumn('enrollments.course_id', 'course_reviews.course_id')
                ->whereIn('enrollments.status', ['approved', 'completed', 'expired']);
        })->update(['is_verified' => true]);
    }

    public function down(): void
    {
        Schema::table('course_reviews', function (Blueprint $t) {
            $t->dropIndex(['course_id', 'is_approved', 'rating']);
            $t->dropColumn(['is_verified', 'display_mode']);
        });
    }
};
