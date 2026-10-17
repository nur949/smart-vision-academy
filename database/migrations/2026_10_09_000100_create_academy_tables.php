<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Core schema shared by the website, coaching, LMS, examinations,
 * publications, resources and administration.
 */
return new class extends Migration
{
    public function up(): void
    {
        $seo = function (Blueprint $t) {
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
        };

        /* ---------------- Settings and governance ---------------- */
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->longText('value')->nullable();
            $t->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('action', 60)->index();
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->string('description', 500)->nullable();
            $t->json('properties')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_methods', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 30)->unique();
            $t->string('account_type')->nullable();
            $t->string('account_number')->nullable();
            $t->string('account_name')->nullable();
            $t->text('instructions')->nullable();
            $t->string('logo')->nullable();
            $t->boolean('needs_transaction')->default(true);
            $t->boolean('for_courses')->default(true);
            $t->boolean('for_books')->default(true);
            $t->boolean('for_training')->default(true);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        /* ---------------- Academic taxonomy ---------------- */
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('course')->index(); // course | book
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('icon', 40)->nullable();
            $t->string('color', 20)->nullable();
            $t->text('description')->nullable();
            $t->string('image')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('programmes', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('short_name', 40)->nullable();
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $t) {
            $t->id();
            $t->foreignId('programme_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('subjects', function (Blueprint $t) {
            $t->id();
            $t->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('code', 30)->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        /* ---------------- Coaching ---------------- */
        Schema::create('courses', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('code', 40)->nullable()->unique();
            $t->string('slug')->unique();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->longText('syllabus')->nullable();
            $t->text('eligibility')->nullable();
            $t->string('duration')->nullable();
            $t->string('mode', 20)->default('online');
            $t->unsignedInteger('seats')->nullable();
            $t->date('deadline')->nullable();
            $t->decimal('fee', 10, 2)->default(0);
            $t->decimal('discount_fee', 10, 2)->nullable();
            $t->unsignedInteger('access_days')->nullable();
            $t->json('benefits')->nullable();
            $t->json('faqs')->nullable();
            $t->string('thumbnail')->nullable();
            $t->string('intro_video')->nullable();
            $t->unsignedInteger('class_count')->nullable();
            $t->unsignedInteger('exam_count')->nullable();
            $t->boolean('needs_bnmc')->default(false);
            $t->boolean('is_featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 40)->nullable();
            $t->foreignId('instructor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->string('schedule')->nullable();
            $t->unsignedInteger('seats')->nullable();
            $t->boolean('is_open')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->string('enrollment_no', 30)->unique();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->default('pending')->index();
            $t->json('admission')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->string('payment_method', 30)->nullable();
            $t->string('sender_number', 30)->nullable();
            $t->string('transaction_id', 80)->nullable();
            $t->string('payment_proof')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('access_starts_at')->nullable();
            $t->timestamp('access_ends_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->text('remarks')->nullable();
            $t->text('admin_note')->nullable();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('verified_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'course_id']);
        });

        /* ---------------- LMS ---------------- */
        Schema::create('modules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->text('description')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('lessons', function (Blueprint $t) {
            $t->id();
            $t->foreignId('module_id')->constrained()->cascadeOnDelete();
            $t->string('title');
            $t->string('type', 20)->default('video');
            $t->string('video_url')->nullable();
            $t->string('live_url')->nullable();
            $t->timestamp('live_at')->nullable();
            $t->unsignedInteger('duration_minutes')->nullable();
            $t->string('file')->nullable();
            $t->longText('body')->nullable();
            $t->unsignedBigInteger('exam_id')->nullable();
            $t->boolean('allow_download')->default(false);
            $t->boolean('is_preview')->default(false);
            $t->timestamp('publish_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('lesson_progress', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->timestamp('viewed_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'lesson_id']);
        });

        Schema::create('discussions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('discussions')->cascadeOnDelete();
            $t->text('body');
            $t->boolean('is_approved')->default(true);
            $t->boolean('is_pinned')->default(false);
            $t->timestamps();
        });

        /* ---------------- Examinations ---------------- */
        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('topic')->nullable();
            $t->string('type', 20)->default('mcq');
            $t->text('question');
            $t->string('image')->nullable();
            $t->json('options')->nullable();
            $t->unsignedTinyInteger('correct_option')->nullable();
            $t->decimal('marks', 6, 2)->default(1);
            $t->text('explanation')->nullable();
            $t->string('difficulty', 10)->default('medium');
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('exams', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('type', 20)->default('mcq'); // mcq | written | mixed
            $t->string('access', 20)->default('public'); // public | login | course
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('description')->nullable();
            $t->text('instructions')->nullable();
            $t->unsignedInteger('duration_minutes')->default(30);
            $t->decimal('pass_mark', 8, 2)->nullable();
            $t->decimal('negative_mark', 6, 2)->default(0);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->unsignedInteger('max_attempts')->default(1);
            $t->boolean('shuffle_questions')->default(false);
            $t->boolean('shuffle_options')->default(false);
            $t->string('show_explanation', 20)->default('after_result'); // never | after_submit | after_result
            $t->string('result_mode', 20)->default('instant'); // instant | manual
            $t->timestamp('result_published_at')->nullable();
            $t->boolean('collect_guest_info')->default(true);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('exam_question', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->decimal('marks', 6, 2)->nullable();
            $t->integer('sort_order')->default(0);
            $t->unique(['exam_id', 'question_id']);
        });

        Schema::create('exam_attempts', function (Blueprint $t) {
            $t->id();
            $t->string('attempt_code', 20)->unique();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('guest_name')->nullable();
            $t->string('guest_phone', 20)->nullable();
            $t->string('guest_email')->nullable();
            $t->string('token', 64)->unique();
            $t->string('status', 20)->default('in_progress')->index(); // in_progress | submitted | marked
            $t->json('question_order')->nullable();
            $t->json('option_orders')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('deadline_at')->nullable();
            $t->timestamp('submitted_at')->nullable();
            $t->unsignedInteger('duration_seconds')->nullable();
            $t->unsignedInteger('attempted')->default(0);
            $t->unsignedInteger('correct')->default(0);
            $t->unsignedInteger('wrong')->default(0);
            $t->unsignedInteger('unanswered')->default(0);
            $t->decimal('gross_marks', 8, 2)->default(0);
            $t->decimal('negative_marks', 8, 2)->default(0);
            $t->decimal('written_marks', 8, 2)->default(0);
            $t->decimal('final_marks', 8, 2)->default(0);
            $t->decimal('total_marks', 8, 2)->default(0);
            $t->decimal('percentage', 6, 2)->default(0);
            $t->boolean('passed')->nullable();
            $t->unsignedInteger('merit_position')->nullable();
            $t->text('feedback')->nullable();
            $t->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('attempt_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('selected_option')->nullable();
            $t->longText('answer_text')->nullable();
            $t->string('answer_file')->nullable();
            $t->boolean('is_correct')->nullable();
            $t->decimal('marks_awarded', 6, 2)->nullable();
            $t->text('feedback')->nullable();
            $t->timestamps();
            $t->unique(['exam_attempt_id', 'question_id']);
        });

        /* ---------------- Publications and commerce ---------------- */
        Schema::create('books', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('subtitle')->nullable();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('programme_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('academic_year_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->string('book_type', 30)->nullable();
            $t->string('author')->nullable();
            $t->string('editor')->nullable();
            $t->string('edition')->nullable();
            $t->unsignedSmallInteger('publish_year')->nullable();
            $t->string('isbn', 30)->nullable();
            $t->string('sku', 40)->nullable()->unique();
            $t->unsignedInteger('pages')->nullable();
            $t->string('language', 30)->nullable();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->json('highlights')->nullable();
            $t->string('cover')->nullable();
            $t->string('sample_file')->nullable();
            $t->decimal('price', 10, 2)->default(0);
            $t->decimal('discount_price', 10, 2)->nullable();
            $t->integer('stock')->default(0);
            $t->unsignedInteger('low_stock_alert')->nullable();
            $t->unsignedInteger('sold_count')->default(0);
            $t->boolean('is_featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 10)->default('fixed'); // fixed | percent
            $t->decimal('value', 10, 2);
            $t->decimal('min_amount', 10, 2)->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('used_count')->default(0);
            $t->timestamp('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('order_no', 30)->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20)->index();
            $t->string('email')->nullable();
            $t->text('address');
            $t->string('district', 60)->nullable();
            $t->string('delivery_zone', 20)->default('inside');
            $t->decimal('subtotal', 10, 2)->default(0);
            $t->decimal('delivery_charge', 10, 2)->default(0);
            $t->decimal('discount', 10, 2)->default(0);
            $t->string('coupon_code', 40)->nullable();
            $t->decimal('total', 10, 2)->default(0);
            $t->string('payment_method', 30)->default('cod');
            $t->string('payment_status', 20)->default('unpaid'); // unpaid | submitted | verified | failed | refunded
            $t->string('sender_number', 30)->nullable();
            $t->string('transaction_id', 80)->nullable();
            $t->string('payment_proof')->nullable();
            $t->string('status', 20)->default('pending')->index();
            $t->string('courier')->nullable();
            $t->string('tracking_no')->nullable();
            $t->text('note')->nullable();
            $t->text('admin_note')->nullable();
            $t->boolean('stock_deducted')->default(false);
            $t->timestamp('shipped_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->decimal('price', 10, 2);
            $t->unsignedInteger('quantity');
            $t->decimal('total', 10, 2);
            $t->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('book_id')->constrained()->cascadeOnDelete();
            $t->integer('change');
            $t->integer('balance');
            $t->string('reason', 30);
            $t->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        /* ---------------- Resources and QR ---------------- */
        Schema::create('resources', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('type', 30)->default('pdf');
            $t->string('access', 20)->default('public'); // public | login | course | batch
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            $t->text('description')->nullable();
            $t->string('file')->nullable();
            $t->string('external_url')->nullable();
            $t->string('video_url')->nullable();
            $t->string('thumbnail')->nullable();
            $t->boolean('allow_download')->default(true);
            $t->unsignedInteger('view_count')->default(0);
            $t->unsignedInteger('download_count')->default(0);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('qr_codes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('title');
            $t->string('target_type', 20)->default('resource'); // resource | exam | book | course | page | url
            $t->unsignedBigInteger('target_id')->nullable();
            $t->string('target_url')->nullable();
            $t->foreignId('book_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note')->nullable();
            $t->unsignedInteger('scan_count')->default(0);
            $t->timestamp('last_scanned_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('qr_scans', function (Blueprint $t) {
            $t->id();
            $t->foreignId('qr_code_id')->constrained()->cascadeOnDelete();
            $t->string('ip_hash', 64)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->nullable();
        });

        /* ---------------- Career, training, research, notices ---------------- */
        Schema::create('career_posts', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('type', 30)->default('pathway'); // pathway | scholarship | opportunity | cv | guide
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('excerpt', 500)->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->string('video_url')->nullable();
            $t->string('file')->nullable();
            $t->string('external_url')->nullable();
            $t->date('deadline')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('trainings', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('excerpt', 500)->nullable();
            $t->longText('description')->nullable();
            $t->string('trainer')->nullable();
            $t->text('trainer_bio')->nullable();
            $t->string('trainer_photo')->nullable();
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->string('schedule')->nullable();
            $t->string('mode', 20)->default('offline');
            $t->string('venue')->nullable();
            $t->string('platform')->nullable();
            $t->decimal('fee', 10, 2)->default(0);
            $t->unsignedInteger('seats')->nullable();
            $t->date('registration_deadline')->nullable();
            $t->string('image')->nullable();
            $t->string('resource_file')->nullable();
            $t->json('outcomes')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('training_registrations', function (Blueprint $t) {
            $t->id();
            $t->string('registration_no', 30)->unique();
            $t->foreignId('training_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('phone', 20);
            $t->string('email')->nullable();
            $t->string('organization')->nullable();
            $t->string('designation')->nullable();
            $t->decimal('amount', 10, 2)->default(0);
            $t->string('payment_method', 30)->nullable();
            $t->string('sender_number', 30)->nullable();
            $t->string('transaction_id', 80)->nullable();
            $t->string('payment_proof')->nullable();
            $t->string('status', 20)->default('pending');
            $t->text('note')->nullable();
            $t->text('admin_note')->nullable();
            $t->timestamps();
        });

        Schema::create('consultancy_services', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('icon', 40)->nullable();
            $t->string('excerpt', 500)->nullable();
            $t->longText('body')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('notices', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category', 30)->default('general')->index();
            $t->longText('body')->nullable();
            $t->string('attachment')->nullable();
            $t->string('external_url')->nullable();
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_public')->default(true);
            $t->boolean('is_pinned')->default(false);
            $t->timestamp('publish_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('reference', 30)->unique();
            $t->string('department', 30)->default('general')->index();
            $t->string('name');
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->string('source')->nullable();
            $t->string('status', 20)->default('new');
            $t->text('admin_note')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        /* ---------------- Website content ---------------- */
        Schema::create('pages', function (Blueprint $t) use ($seo) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('excerpt', 500)->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->boolean('is_system')->default(false);
            $t->boolean('in_footer')->default(false);
            $t->boolean('is_active')->default(true);
            $seo($t);
            $t->timestamps();
        });

        Schema::create('team_members', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('designation')->nullable();
            $t->string('qualification')->nullable();
            $t->string('photo')->nullable();
            $t->text('bio')->nullable();
            $t->string('group', 30)->default('faculty');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('role')->nullable();
            $t->string('photo')->nullable();
            $t->text('quote');
            $t->string('achievement')->nullable();
            $t->unsignedTinyInteger('rating')->default(5);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('group', 30)->default('general');
            $t->string('question');
            $t->text('answer');
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('stats', function (Blueprint $t) {
            $t->id();
            $t->string('label');
            $t->string('value', 30);
            $t->string('icon', 40)->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('sliders', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('subtitle', 500)->nullable();
            $t->string('image')->nullable();
            $t->string('button_text')->nullable();
            $t->string('button_url')->nullable();
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('backups', function (Blueprint $t) {
            $t->id();
            $t->string('filename');
            $t->string('type', 20)->default('database'); // database | files | full
            $t->unsignedBigInteger('size')->default(0);
            $t->string('trigger', 20)->default('manual');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('restored_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'backups', 'sliders', 'stats', 'faqs', 'testimonials', 'team_members', 'pages', 'inquiries', 'notices',
            'consultancy_services', 'training_registrations', 'trainings', 'career_posts', 'qr_scans', 'qr_codes',
            'resources', 'stock_movements', 'order_items', 'orders', 'coupons', 'books', 'attempt_answers',
            'exam_attempts', 'exam_question', 'exams', 'questions', 'discussions', 'lesson_progress', 'lessons',
            'modules', 'enrollments', 'batches', 'courses', 'subjects', 'academic_years', 'programmes', 'categories',
            'payment_methods', 'notifications', 'activity_logs', 'settings',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
