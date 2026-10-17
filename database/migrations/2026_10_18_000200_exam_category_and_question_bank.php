<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Oct 2026 feedback: exam categories (lecture quiz / subject test / model test),
 * year-wise question bank (academic year on questions), and paper-exam marks
 * imported into the combined leaderboard (a paper flag on attempts).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('exams', function (Blueprint $t) {
            if (! Schema::hasColumn('exams', 'category')) {
                $t->string('category', 20)->default('model_test')->after('type');
            }
        });
        Schema::table('questions', function (Blueprint $t) {
            if (! Schema::hasColumn('questions', 'academic_year_id')) {
                $t->foreignId('academic_year_id')->nullable()->after('subject_id')->constrained('academic_years')->nullOnDelete();
            }
        });
        Schema::table('exam_attempts', function (Blueprint $t) {
            if (! Schema::hasColumn('exam_attempts', 'is_paper')) {
                $t->boolean('is_paper')->default(false)->after('status');
            }
        });

        // A lecture-linked exam is a lecture quiz.
        if (Schema::hasColumn('lessons', 'exam_id')) {
            $quizIds = \Illuminate\Support\Facades\DB::table('lessons')->whereNotNull('exam_id')->pluck('exam_id')->all();
            if ($quizIds) {
                \Illuminate\Support\Facades\DB::table('exams')->whereIn('id', $quizIds)->update(['category' => 'lecture_quiz']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('exams', fn (Blueprint $t) => $t->dropColumn('category'));
        Schema::table('questions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('academic_year_id');
        });
        Schema::table('exam_attempts', fn (Blueprint $t) => $t->dropColumn('is_paper'));
    }
};
