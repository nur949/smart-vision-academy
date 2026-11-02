<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Teacher panel: approval workflow on teacher content (lessons, materials,
 * questions), course announcements and teacher payouts.
 * Everything that already exists stays approved.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['lessons', 'lesson_materials', 'questions'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->string('approval_status', 10)->default('approved')->index();
                $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $t->timestamp('reviewed_at')->nullable();
                $t->string('review_note', 500)->nullable();
                if (! Schema::hasColumn($table, 'created_by')) {
                    $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

        Schema::table('lessons', function (Blueprint $t) {
            $t->timestamp('students_notified_at')->nullable();
        });

        Schema::create('course_announcements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->text('body');
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->index(['course_id', 'published_at']);
        });

        Schema::create('teacher_payouts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('month');
            $t->decimal('amount', 12, 2);
            $t->string('basis', 500)->nullable();
            $t->string('status', 10)->default('pending')->index();
            $t->timestamp('paid_at')->nullable();
            $t->string('method', 40)->nullable();
            $t->string('reference', 100)->nullable();
            $t->timestamps();
            $t->index(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_payouts');
        Schema::dropIfExists('course_announcements');

        Schema::table('lessons', fn (Blueprint $t) => $t->dropColumn('students_notified_at'));

        foreach (['lessons' => true, 'lesson_materials' => true, 'questions' => false] as $table => $dropCreator) {
            Schema::table($table, function (Blueprint $t) use ($dropCreator) {
                $t->dropConstrainedForeignId('reviewed_by');
                if ($dropCreator) {
                    $t->dropConstrainedForeignId('created_by');
                }
                $t->dropColumn(['approval_status', 'reviewed_at', 'review_note']);
            });
        }
    }
};
