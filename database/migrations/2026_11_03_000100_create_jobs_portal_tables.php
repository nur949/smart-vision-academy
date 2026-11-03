<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jobs & Recruitment: admin-curated vacancies that link to the original
 * application route, learners' saved jobs with a personal tracker, problem
 * reports, CV and application resources, and applications for the
 * Academy's own vacancies.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('slug')->unique();
            $t->string('organisation');
            $t->string('category', 20)->index();
            $t->string('employment_type', 20)->default('full_time');
            $t->string('location')->nullable();
            $t->string('country', 80)->default('Bangladesh');
            $t->unsignedInteger('vacancies')->nullable();
            $t->string('qualification');
            $t->text('qualification_detail')->nullable();
            $t->decimal('experience_years', 4, 1)->nullable();
            $t->string('experience_text')->nullable();
            $t->longText('responsibilities')->nullable();
            $t->text('benefits')->nullable();
            $t->string('salary_text')->nullable();
            $t->json('tags')->nullable();
            $t->date('deadline_date')->nullable();
            $t->time('deadline_time')->nullable();
            $t->string('deadline_timezone', 40)->default('Asia/Dhaka');
            $t->date('deadline_extended_from')->nullable();
            $t->date('published_on')->nullable();
            $t->date('last_checked_on')->nullable();
            $t->string('source_name')->nullable();
            $t->string('source_url', 500)->nullable();
            $t->string('apply_method', 20)->default('online');
            $t->string('apply_url', 500)->nullable();
            $t->text('apply_instructions')->nullable();
            $t->string('attachment')->nullable();
            $t->boolean('attachment_authorised')->default(false);
            $t->boolean('is_own')->default(false);
            $t->json('related_course_codes')->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->boolean('is_featured')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
            $t->index(['status', 'deadline_date']);
        });

        Schema::create('job_saves', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('interested');
            $t->date('applied_on')->nullable();
            $t->date('interview_on')->nullable();
            $t->text('note')->nullable();
            $t->boolean('remind')->default(false);
            $t->timestamp('reminded_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'job_post_id']);
        });

        Schema::create('job_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('reason', 30);
            $t->text('message')->nullable();
            $t->string('status', 20)->default('open')->index();
            $t->char('ip_hash', 64)->nullable();
            $t->timestamps();
        });

        Schema::create('job_applications', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->nullable()->unique();
            $t->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 20)->default('draft')->index();
            $t->string('full_name');
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('qualification')->nullable();
            $t->decimal('experience_years', 4, 1)->nullable();
            $t->string('current_position')->nullable();
            $t->text('cover_note')->nullable();
            $t->string('cv_path')->nullable();
            $t->string('cv_name')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->json('history')->nullable();
            $t->timestamp('cv_deleted_at')->nullable();
            $t->timestamps();
            $t->unique(['job_post_id', 'user_id']);
        });

        Schema::create('cv_resources', function (Blueprint $t) {
            $t->id();
            $t->string('group', 30)->index();
            $t->string('title');
            $t->string('title_bn')->nullable();
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->string('intended_use')->nullable();
            $t->string('language', 40)->nullable();
            $t->string('layout_note')->nullable();
            $t->text('instructions')->nullable();
            $t->string('preview_image')->nullable();
            $t->string('word_file')->nullable();
            $t->string('pdf_file')->nullable();
            $t->string('external_url', 500)->nullable();
            $t->string('cost', 20)->nullable();
            $t->date('last_checked_on')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cv_resources');
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_reports');
        Schema::dropIfExists('job_saves');
        Schema::dropIfExists('job_posts');
    }
};
