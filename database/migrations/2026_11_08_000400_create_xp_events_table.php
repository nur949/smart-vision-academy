<?php

use App\Services\Xp;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Experience points (App\Services\Xp): one row per paid activity, unique per user, source and
 * reference, and a running total on users for the league lookup. Past activity is credited once
 * from the existing records, so students start in the league their work already earned.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('source', 20);
            $t->string('ref', 60);
            $t->unsignedSmallInteger('points');
            $t->timestamp('created_at')->nullable();
            $t->unique(['user_id', 'source', 'ref']);
            $t->index(['created_at', 'user_id']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->unsignedInteger('xp')->default(0)->index();
        });

        $this->backfill();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropIndex(['xp']);
            $t->dropColumn('xp');
        });
        Schema::dropIfExists('xp_events');
    }

    private function backfill(): void
    {
        $students = fn ($q, string $col) => $q->whereIn($col, DB::table('users')->where('role', 'student')->select('id'));
        $p = Xp::POINTS;
        $rows = [];
        $flush = function (bool $force = false) use (&$rows) {
            if ($rows && ($force || count($rows) >= 500)) {
                DB::table('xp_events')->insertOrIgnore($rows);
                $rows = [];
            }
        };

        // Question bank practice: one credit per question, capped so heavy repetition of one question does not dominate.
        $students(DB::table('qb_practice_answers'), 'user_id')->orderBy('id')
            ->chunk(1000, function ($chunk) use (&$rows, $flush, $p) {
                foreach ($chunk as $a) {
                    $right = (int) $a->correct_count;
                    $wrong = max(0, (int) $a->attempts - $right);
                    $points = min(30, $right * $p['mcq_correct'] + $wrong * $p['mcq_wrong']);
                    if ($points > 0) {
                        $rows[] = ['user_id' => $a->user_id, 'source' => 'mcq', 'ref' => 'past:q'.$a->question_id, 'points' => $points, 'created_at' => $a->updated_at ?? $a->created_at];
                        $flush();
                    }
                }
            });

        $students(DB::table('exam_attempts')->join('exams', 'exams.id', '=', 'exam_attempts.exam_id'), 'exam_attempts.user_id')
            ->where('exam_attempts.status', '!=', 'in_progress')->whereNotNull('exam_attempts.submitted_at')
            ->select('exam_attempts.id', 'exam_attempts.user_id', 'exam_attempts.percentage', 'exam_attempts.submitted_at', 'exams.is_practice')
            ->orderBy('exam_attempts.id')
            ->chunk(1000, function ($chunk) use (&$rows, $flush) {
                foreach ($chunk as $a) {
                    $rows[] = ['user_id' => $a->user_id, 'source' => 'exam', 'ref' => (string) $a->id, 'points' => Xp::examPoints($a->percentage !== null ? (float) $a->percentage : null, (bool) $a->is_practice), 'created_at' => $a->submitted_at];
                    $flush();
                }
            });

        $students(DB::table('lesson_progress'), 'user_id')->whereNotNull('completed_at')->orderBy('id')
            ->chunk(1000, function ($chunk) use (&$rows, $flush, $p) {
                foreach ($chunk as $l) {
                    $rows[] = ['user_id' => $l->user_id, 'source' => 'lesson', 'ref' => (string) $l->lesson_id, 'points' => $p['lesson'], 'created_at' => $l->completed_at];
                    $flush();
                }
            });

        if (Schema::hasTable('daily_question_answers')) {
            $students(DB::table('daily_question_answers'), 'user_id')->orderBy('id')
                ->chunk(1000, function ($chunk) use (&$rows, $flush, $p) {
                    foreach ($chunk as $d) {
                        $rows[] = ['user_id' => $d->user_id, 'source' => 'daily', 'ref' => substr((string) $d->date, 0, 10), 'points' => $p['daily_question'] + ($d->correct ? $p['daily_question_correct'] : 0), 'created_at' => $d->created_at];
                        $flush();
                    }
                });
        }
        $flush(true);

        DB::table('users')->joinSub(
            DB::table('xp_events')->groupBy('user_id')->selectRaw('user_id, SUM(points) as total'), 'x', 'x.user_id', '=', 'users.id'
        )->update(['users.xp' => DB::raw('x.total')]);
    }
};
