<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Question Bank & Practice branch (Oct 2026 feedback).
 *
 * A paper is one real (or labelled reconstructed/model) exam paper. It keeps its
 * original question order and can be found through several categories and posts
 * without being uploaded twice. Learner state: bookmarks, reads (reading
 * completion), practice answers (accuracy) and daily study logs, kept separate.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qb_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('qb_categories')->nullOnDelete();
            $t->string('group', 20)->index(); // admission, jobs, academic, licensing
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('slug')->unique();
            $t->string('icon', 40)->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('qb_institutions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('short_name', 40)->nullable();
            $t->string('slug')->unique();
            $t->string('kind', 30)->default('commission'); // commission, directorate, ministry, autonomous, ngo, university, college, council
            $t->string('logo')->nullable();
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('qb_posts', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('name_bn')->nullable();
            $t->string('slug')->unique();
            $t->string('group', 20)->default('nurse'); // nurse, midwife, other
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('papers', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_en')->nullable();
            $t->string('slug')->unique();
            $t->foreignId('qb_institution_id')->nullable()->constrained('qb_institutions')->nullOnDelete();
            $t->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('session', 30)->nullable();
            $t->unsignedSmallInteger('year')->nullable()->index();
            $t->date('exam_date')->nullable()->index();
            $t->string('paper_type', 20)->default('mcq'); // mcq, written, mixed
            $t->string('stage', 20)->nullable(); // preliminary, written, viva, final
            $t->decimal('original_marks', 8, 2)->nullable();
            $t->unsignedSmallInteger('original_minutes')->nullable();
            $t->string('access', 20)->default('public'); // public, login, course
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('answers_released')->default(true);
            $t->string('origin', 20)->default('previous'); // previous, reconstructed, model
            $t->string('source_note')->nullable();
            $t->string('source_file')->nullable();
            $t->boolean('allow_download')->default(false);
            $t->text('description')->nullable();
            $t->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('view_count')->default(0);
            $t->unsignedInteger('download_count')->default(0);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('paper_qb_category', function (Blueprint $t) {
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('qb_category_id')->constrained('qb_categories')->cascadeOnDelete();
            $t->primary(['paper_id', 'qb_category_id']);
        });

        Schema::create('paper_qb_post', function (Blueprint $t) {
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('qb_post_id')->constrained('qb_posts')->cascadeOnDelete();
            $t->primary(['paper_id', 'qb_post_id']);
        });

        Schema::create('paper_question', function (Blueprint $t) {
            $t->foreignId('paper_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedSmallInteger('number')->default(0);
            $t->string('section', 80)->nullable();
            $t->decimal('marks', 6, 2)->nullable();
            $t->primary(['paper_id', 'question_id']);
            $t->index(['paper_id', 'number']);
        });

        Schema::table('questions', function (Blueprint $t) {
            $t->string('origin', 20)->default('model')->after('type'); // previous, reconstructed, model
            $t->text('model_answer')->nullable()->after('explanation');
            $t->text('answer_guidance')->nullable()->after('model_answer');
            $t->date('fact_date')->nullable()->after('answer_guidance');
            $t->boolean('explanation_reviewed')->default(false)->after('fact_date');
            $t->index(['subject_id', 'topic']);
        });

        Schema::table('exams', function (Blueprint $t) {
            $t->boolean('allow_written_upload')->default(false)->after('type');
        });
        // Keep teacher-marked uploads on for existing coaching written exams.
        DB::table('exams')->whereIn('type', ['written', 'mixed'])->where('is_practice', false)->update(['allow_written_upload' => true]);

        Schema::create('qb_bookmarks', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->primary(['user_id', 'question_id']);
        });

        Schema::create('qb_reads', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->primary(['user_id', 'question_id']);
        });

        Schema::create('qb_practice_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('selected_option')->nullable();
            $t->boolean('is_correct')->default(false);
            $t->unsignedSmallInteger('attempts')->default(1);
            $t->unsignedSmallInteger('correct_count')->default(0);
            $t->timestamps();
            $t->unique(['user_id', 'question_id']);
            $t->index(['user_id', 'is_correct']);
        });

        Schema::create('qb_study_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('day');
            $t->unsignedInteger('seconds')->default(0);
            $t->unsignedInteger('answered')->default(0);
            $t->unsignedInteger('correct')->default(0);
            $t->unique(['user_id', 'day']);
        });

        Schema::create('question_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->foreignId('paper_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 30);
            $t->text('note')->nullable();
            $t->string('status', 20)->default('open')->index();
            $t->text('admin_note')->nullable();
            $t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_reports');
        Schema::dropIfExists('qb_study_logs');
        Schema::dropIfExists('qb_practice_answers');
        Schema::dropIfExists('qb_reads');
        Schema::dropIfExists('qb_bookmarks');
        Schema::table('exams', fn (Blueprint $t) => $t->dropColumn('allow_written_upload'));
        Schema::table('questions', function (Blueprint $t) {
            $t->dropIndex(['subject_id', 'topic']);
            $t->dropColumn(['origin', 'model_answer', 'answer_guidance', 'fact_date', 'explanation_reviewed']);
        });
        Schema::dropIfExists('paper_question');
        Schema::dropIfExists('paper_qb_post');
        Schema::dropIfExists('paper_qb_category');
        Schema::dropIfExists('papers');
        Schema::dropIfExists('qb_posts');
        Schema::dropIfExists('qb_institutions');
        Schema::dropIfExists('qb_categories');
    }
};
