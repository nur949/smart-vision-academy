<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Career & Research, Professional Training and More pages (Oct 2026 feedback):
 * service detail fields, article/scholarship metadata, enquiry ownership and
 * history, richer training pages and registrations, resource purpose, news and
 * activities, official links with permanent redirects, branch contact details.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('consultancy_services', function (Blueprint $t) {
            $t->string('group', 20)->default('research')->after('slug'); // career, higher_education, research
            $t->string('image')->nullable()->after('icon');
            $t->text('audience')->nullable();
            $t->json('support')->nullable();
            $t->json('process')->nullable();
            $t->string('mentor_name')->nullable();
            $t->string('mentor_role')->nullable();
            $t->text('mentor_bio')->nullable();
            $t->string('mentor_photo')->nullable();
            $t->text('fees_note')->nullable();
            $t->json('faqs')->nullable();
        });

        Schema::table('career_posts', function (Blueprint $t) {
            $t->string('author')->nullable();
            $t->string('reviewer')->nullable();
            $t->text('sources')->nullable();
            $t->string('country')->nullable();
            $t->string('study_level', 40)->nullable();
            $t->string('funding_type', 40)->nullable();
            $t->foreignId('consultancy_service_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::table('inquiries', function (Blueprint $t) {
            $t->foreignId('consultancy_service_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('training_id')->nullable()->constrained()->nullOnDelete();
            $t->string('qualification')->nullable();
            $t->string('preferred_contact', 30)->nullable();
            $t->string('preferred_time')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('appointment_at')->nullable();
        });
        DB::table('inquiries')->where('status', 'resolved')->update(['status' => 'closed']);

        Schema::create('inquiry_updates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20)->nullable();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        Schema::table('trainings', function (Blueprint $t) {
            $t->string('category', 30)->nullable()->after('slug');
            $t->string('status', 20)->default('auto')->after('category'); // auto, coming_soon, completed
            $t->decimal('duration_hours', 6, 1)->nullable();
            $t->text('audience')->nullable();
            $t->string('provider')->nullable();
            $t->json('modules')->nullable();
            $t->text('practical')->nullable();
            $t->text('assessment')->nullable();
            $t->text('certificate_note')->nullable();
            $t->text('cancellation_terms')->nullable();
            $t->json('gallery')->nullable();
            $t->json('faqs')->nullable();
        });

        Schema::table('training_registrations', function (Blueprint $t) {
            $t->string('kind', 20)->default('registration')->after('training_id'); // registration, interest
            $t->timestamp('certificate_issued_at')->nullable();
            $t->string('certificate_no', 40)->nullable()->unique();
        });

        Schema::table('resources', function (Blueprint $t) {
            $t->string('purpose', 20)->nullable()->after('type'); // admission, jobs, academic, licensing, career, research
            $t->unsignedSmallInteger('page_count')->nullable();
            $t->string('file_size', 20)->nullable();
            $t->string('edition', 60)->nullable();
            $t->string('duration', 20)->nullable();
        });

        Schema::create('news_posts', function (Blueprint $t) {
            $t->id();
            $t->string('type', 20)->default('news'); // news, video, event, social
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->json('gallery')->nullable();
            $t->string('video_url')->nullable();
            $t->dateTime('event_at')->nullable();
            $t->string('venue')->nullable();
            $t->string('registration_url')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['type', 'published_at']);
        });

        Schema::create('official_links', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('icon', 40)->nullable();
            $t->string('purpose')->nullable();
            $t->string('url', 500);
            $t->unsignedInteger('click_count')->default(0);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('branches', function (Blueprint $t) {
            $t->string('email')->nullable();
            $t->string('hours')->nullable();
            $t->string('map_url', 500)->nullable();
        });

        Schema::table('notices', function (Blueprint $t) {
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notices', fn (Blueprint $t) => $t->dropConstrainedForeignId('branch_id'));
        Schema::table('branches', fn (Blueprint $t) => $t->dropColumn(['email', 'hours', 'map_url']));
        Schema::dropIfExists('official_links');
        Schema::dropIfExists('news_posts');
        Schema::table('resources', fn (Blueprint $t) => $t->dropColumn(['purpose', 'page_count', 'file_size', 'edition', 'duration']));
        Schema::table('training_registrations', fn (Blueprint $t) => $t->dropColumn(['kind', 'certificate_issued_at', 'certificate_no']));
        Schema::table('trainings', fn (Blueprint $t) => $t->dropColumn(['category', 'status', 'duration_hours', 'audience', 'provider', 'modules', 'practical', 'assessment', 'certificate_note', 'cancellation_terms', 'gallery', 'faqs']));
        Schema::dropIfExists('inquiry_updates');
        Schema::table('inquiries', function (Blueprint $t) {
            $t->dropConstrainedForeignId('consultancy_service_id');
            $t->dropConstrainedForeignId('training_id');
            $t->dropConstrainedForeignId('assigned_to');
            $t->dropColumn(['qualification', 'preferred_contact', 'preferred_time', 'appointment_at']);
        });
        Schema::table('career_posts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('consultancy_service_id');
            $t->dropColumn(['author', 'reviewer', 'sources', 'country', 'study_level', 'funding_type']);
        });
        Schema::table('consultancy_services', fn (Blueprint $t) => $t->dropColumn(['group', 'image', 'audience', 'support', 'process', 'mentor_name', 'mentor_role', 'mentor_bio', 'mentor_photo', 'fees_note', 'faqs']));
    }
};
