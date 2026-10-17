<?php

use App\Models\Category;
use App\Models\Course;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Version 2: OTP sign-in, course extras (WhatsApp group, bundled book), lecture materials, reviews, quiz rules, practice sessions. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('otp_codes')) {
            Schema::create('otp_codes', function (Blueprint $t) {
                $t->id();
                $t->string('identifier', 190)->index();
                $t->string('code_hash');
                $t->unsignedTinyInteger('attempts')->default(0);
                $t->dateTime('expires_at');
                $t->timestamp('used_at')->nullable();
                $t->string('ip', 45)->nullable();
                $t->timestamps();
            });
        }
        Schema::table('courses', function (Blueprint $t) {
            if (! Schema::hasColumn('courses', 'whatsapp_group_url')) {
                $t->string('whatsapp_group_url')->nullable();
                $t->foreignId('bundled_book_id')->nullable()->constrained('books')->nullOnDelete();
                $t->json('features')->nullable();
                $t->json('outcomes')->nullable();
            }
        });
        Schema::table('modules', function (Blueprint $t) {
            if (! Schema::hasColumn('modules', 'subject_id')) {
                $t->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            }
        });
        if (! Schema::hasTable('lesson_materials')) {
            Schema::create('lesson_materials', function (Blueprint $t) {
                $t->id();
                $t->foreignId('lesson_id')->constrained()->cascadeOnDelete();
                $t->string('title');
                $t->string('file')->nullable();
                $t->string('url')->nullable();
                $t->boolean('allow_download')->default(true);
                $t->integer('sort_order')->default(0);
                $t->timestamps();
            });
        }
        Schema::table('lessons', function (Blueprint $t) {
            if (! Schema::hasColumn('lessons', 'exam_id')) {
                $t->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
            }
        });
        Schema::table('lesson_progress', function (Blueprint $t) {
            if (! Schema::hasColumn('lesson_progress', 'position_seconds')) {
                $t->unsignedInteger('position_seconds')->default(0);
            }
        });
        Schema::table('questions', function (Blueprint $t) {
            if (! Schema::hasColumn('questions', 'penalty')) {
                $t->decimal('penalty', 5, 2)->nullable();
                $t->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
            }
        });
        Schema::table('exams', function (Blueprint $t) {
            if (! Schema::hasColumn('exams', 'tab_switch_limit')) {
                $t->unsignedTinyInteger('tab_switch_limit')->default(3);
                $t->foreignId('lesson_id')->nullable()->constrained()->nullOnDelete();
                $t->boolean('is_practice')->default(false);
            }
        });
        Schema::table('exam_attempts', function (Blueprint $t) {
            if (! Schema::hasColumn('exam_attempts', 'tab_switches')) {
                $t->unsignedTinyInteger('tab_switches')->default(0);
                $t->string('submit_reason', 20)->nullable();
            }
        });
        if (! Schema::hasTable('tab_switch_logs')) {
            Schema::create('tab_switch_logs', function (Blueprint $t) {
                $t->id();
                $t->foreignId('exam_attempt_id')->constrained()->cascadeOnDelete();
                $t->dateTime('left_at');
                $t->timestamp('back_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('practice_sessions')) {
            Schema::create('practice_sessions', function (Blueprint $t) {
                $t->id();
                $t->string('token', 64)->unique();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('mode', 10)->default('practice');
                $t->json('settings');
                $t->json('question_ids');
                $t->json('answers')->nullable();
                $t->foreignId('exam_id')->nullable()->constrained()->nullOnDelete();
                $t->timestamp('finished_at')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('course_reviews')) {
            Schema::create('course_reviews', function (Blueprint $t) {
                $t->id();
                $t->foreignId('course_id')->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('name');
                $t->unsignedTinyInteger('rating')->default(5);
                $t->text('body');
                $t->boolean('is_approved')->default(false);
                $t->timestamps();
            });
        }
        Schema::table('books', function (Blueprint $t) {
            if (! Schema::hasColumn('books', 'specialty')) {
                $t->string('specialty')->nullable();
            }
        });
        // Diploma in Midwifery coaching belongs to the midwifery category.
        $mid = Category::where('type', 'course')->where('slug', 'midwifery-prep')->value('id');
        if ($mid) {
            Course::where('code', 'ACA-MID-1')->update(['category_id' => $mid]);
        }
    }

    public function down(): void
    {
        foreach (['course_reviews', 'practice_sessions', 'tab_switch_logs', 'lesson_materials', 'otp_codes'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
