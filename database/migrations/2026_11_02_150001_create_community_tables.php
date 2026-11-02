<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected array $groupLinks = ['telegram_group_url', 'facebook_group_url', 'discord_url'];

    public function up(): void
    {
        Schema::table('courses', function (Blueprint $t) {
            foreach ($this->groupLinks as $col) {
                if (! Schema::hasColumn('courses', $col)) {
                    $t->string($col)->nullable();
                }
            }
        });
        Schema::table('batches', function (Blueprint $t) {
            foreach (['whatsapp_group_url', ...$this->groupLinks] as $col) {
                if (! Schema::hasColumn('batches', $col)) {
                    $t->string($col)->nullable();
                }
            }
        });

        Schema::create('forum_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title', 200);
            $t->string('slug', 220)->unique();
            $t->text('body');
            $t->string('image')->nullable();
            $t->unsignedInteger('votes_count')->default(0);
            $t->unsignedInteger('answers_count')->default(0);
            $t->unsignedInteger('views')->default(0);
            $t->unsignedBigInteger('accepted_answer_id')->nullable()->index();
            $t->boolean('is_hidden')->default(false);
            $t->timestamp('last_activity_at')->nullable();
            $t->timestamps();
            $t->index(['is_hidden', 'last_activity_at']);
            $t->index(['is_hidden', 'votes_count']);
        });

        Schema::create('forum_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->constrained('forum_questions')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->text('body');
            $t->unsignedInteger('votes_count')->default(0);
            $t->boolean('is_hidden')->default(false);
            $t->timestamps();
            $t->index(['question_id', 'is_hidden']);
        });

        Schema::create('forum_votes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('votable_type', 20);
            $t->unsignedBigInteger('votable_id');
            $t->timestamps();
            $t->unique(['user_id', 'votable_type', 'votable_id']);
            $t->index(['votable_type', 'votable_id']);
        });

        Schema::create('forum_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('forum_questions')->cascadeOnDelete();
            $t->foreignId('answer_id')->nullable()->constrained('forum_answers')->cascadeOnDelete();
            $t->string('reason', 30);
            $t->string('note', 500)->nullable();
            $t->string('status', 20)->default('open')->index();
            $t->string('admin_note', 500)->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'question_id', 'answer_id']);
        });

        Schema::create('alumni', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('photo')->nullable();
            $t->string('batch_label', 80)->nullable();
            $t->unsignedSmallInteger('passing_year')->nullable()->index();
            $t->string('exam_passed', 160)->nullable();
            $t->string('current_position', 160)->nullable();
            $t->string('institution', 200)->nullable()->index();
            $t->string('city', 100)->nullable();
            $t->string('country', 100)->default('Bangladesh')->index();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->text('quote')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('source', 10)->default('admin');
            $t->boolean('consent')->default(false);
            $t->integer('sort_order')->default(0);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
        });

        Schema::create('study_buddy_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $t->json('subjects')->nullable();
            $t->string('preferred_time', 20)->nullable();
            $t->string('mode', 10)->default('online');
            $t->string('whatsapp', 20)->nullable();
            $t->string('about', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['is_active', 'course_id', 'batch_id']);
        });

        Schema::create('study_buddy_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('from_user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('to_user_id')->constrained('users')->cascadeOnDelete();
            $t->string('status', 20)->default('pending')->index();
            $t->string('message', 300)->nullable();
            $t->timestamp('responded_at')->nullable();
            $t->timestamps();
            $t->unique(['from_user_id', 'to_user_id']);
            $t->index(['to_user_id', 'status']);
        });

        Schema::create('lesson_chat_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->text('body');
            $t->unsignedInteger('offset_seconds')->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->string('source', 10)->default('live');
            $t->boolean('is_hidden')->default(false);
            $t->timestamps();
            $t->index(['lesson_id', 'id']);
        });

        Schema::create('webinars', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('slug', 220)->unique();
            $t->string('speaker_name', 120)->nullable();
            $t->string('speaker_title', 200)->nullable();
            $t->string('speaker_photo')->nullable();
            $t->dateTime('starts_at')->index();
            $t->unsignedSmallInteger('duration_minutes')->default(60);
            $t->string('platform_url')->nullable();
            $t->boolean('registration_open')->default(true);
            $t->string('recording_url')->nullable();
            $t->string('excerpt', 300)->nullable();
            $t->longText('description')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->timestamp('reminder_sent_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->timestamps();
        });

        Schema::create('webinar_registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('webinar_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('email', 150)->nullable();
            $t->timestamp('reminded_at')->nullable();
            $t->timestamps();
            $t->unique(['webinar_id', 'phone']);
        });
    }

    public function down(): void
    {
        foreach (['webinar_registrations', 'webinars', 'lesson_chat_messages', 'study_buddy_requests', 'study_buddy_profiles', 'alumni', 'forum_reports', 'forum_votes', 'forum_answers', 'forum_questions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('batches', function (Blueprint $t) {
            $t->dropColumn(['whatsapp_group_url', ...$this->groupLinks]);
        });
        Schema::table('courses', function (Blueprint $t) {
            $t->dropColumn($this->groupLinks);
        });
    }
};
