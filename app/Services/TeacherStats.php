<?php

namespace App\Services;

use App\Models\Course;
use App\Models\Discussion;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Numbers behind the teacher panel and the admin teacher analytics:
 * per-course students and ratings, per-student progress, unanswered doubts.
 */
class TeacherStats
{
    /** Progress this many points below the cohort average counts as falling behind. */
    public const BEHIND_GAP = 25;

    public static function quietDays(): int
    {
        return max(1, (int) setting('teach_quiet_days', 7));
    }

    public static function courses(User $teacher): Collection
    {
        return Course::forStaff($teacher)
            ->withCount(['enrollments as students_count' => fn ($q) => self::activeEnrollment($q), 'reviews', 'modules'])
            ->withAvg('reviews', 'rating')
            ->orderBy('title')->get(['id', 'title', 'slug', 'code', 'instructor_id', 'is_active', 'thumbnail']);
    }

    public static function activeEnrollment($q)
    {
        return $q->where('status', 'approved')->where(fn ($w) => $w->whereNull('access_ends_at')->orWhere('access_ends_at', '>', now()));
    }

    /**
     * One row per student with current access: lesson completion, last activity,
     * exam average and the two warning flags. Cached for ten minutes.
     */
    public static function progress(Course $course): Collection
    {
        return collect(cache()->remember("teach.progress.{$course->id}", 600, fn () => self::buildProgress($course)));
    }

    protected static function buildProgress(Course $course): array
    {
        $enrollments = self::activeEnrollment($course->enrollments())->with(['user:id,name,phone', 'batch:id,name'])->get();
        if ($enrollments->isEmpty()) {
            return [];
        }
        $lessons = Lesson::query()->available()->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->where('modules.course_id', $course->id)->where('modules.is_active', true)
            ->get(['lessons.id', 'modules.batch_id']);
        $courseWide = $lessons->whereNull('batch_id')->pluck('id');
        $byBatch = $lessons->whereNotNull('batch_id')->groupBy('batch_id')->map->pluck('id');
        $userIds = $enrollments->pluck('user_id')->unique();

        $done = LessonProgress::whereIn('user_id', $userIds)->whereIn('lesson_id', $lessons->pluck('id'))->whereNotNull('completed_at')
            ->get(['user_id', 'lesson_id'])->groupBy('user_id')->map->pluck('lesson_id');
        $lastSeen = LessonProgress::whereIn('user_id', $userIds)->whereIn('lesson_id', $lessons->pluck('id'))
            ->groupBy('user_id')->selectRaw('user_id, MAX(updated_at) AS last_at')->pluck('last_at', 'user_id');
        $scores = ExamAttempt::whereIn('exam_id', Exam::where('course_id', $course->id)->pluck('id'))->whereIn('user_id', $userIds)
            ->whereIn('status', ['submitted', 'marked'])->groupBy('user_id')
            ->selectRaw('user_id, AVG(percentage) AS avg_pct, COUNT(*) AS taken')->get()->keyBy('user_id');

        $rows = $enrollments->map(function ($e) use ($courseWide, $byBatch, $done, $lastSeen, $scores) {
            $visible = $courseWide->merge($byBatch->get($e->batch_id, collect()));
            $completed = $visible->intersect($done->get($e->user_id, collect()))->count();
            $score = $scores->get($e->user_id);

            return [
                'enrollment_id' => $e->id, 'user_id' => $e->user_id, 'name' => $e->user?->name, 'phone' => $e->user?->phone,
                'batch' => $e->batch?->name, 'batch_id' => $e->batch_id, 'done' => $completed, 'total' => $visible->count(),
                'percent' => $visible->count() ? (int) round($completed / $visible->count() * 100) : 0,
                'last_at' => $lastSeen->get($e->user_id), 'exam_avg' => $score ? round((float) $score->avg_pct, 1) : null,
                'exams_taken' => (int) ($score->taken ?? 0),
            ];
        });

        $cohort = (float) $rows->avg('percent');
        $quietSince = now()->subDays(self::quietDays());

        return $rows->map(fn ($r) => $r + [
            'cohort' => round($cohort),
            'quiet' => ! $r['last_at'] || Carbon::parse($r['last_at'])->lt($quietSince),
            'behind' => $cohort >= 20 && $r['percent'] < $cohort - self::BEHIND_GAP,
        ])->sortBy('name')->values()->all();
    }

    /** Top-level student posts in the teacher's courses that no staff member has replied to yet. */
    public static function unansweredDoubts(User $teacher): Builder
    {
        return Discussion::forStaff($teacher)->whereNull('parent_id')->where('is_approved', true)
            ->whereHas('user', fn ($u) => $u->where('role', 'student'))
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('discussions as r')->join('users as ru', 'ru.id', '=', 'r.user_id')
                ->whereColumn('r.parent_id', 'discussions.id')->where('ru.role', '!=', 'student'));
    }

    /** Admin analytics: one row per instructor for the given month. Cached for ten minutes. */
    public static function monthly(Carbon $month): Collection
    {
        $from = $month->copy()->startOfMonth();
        $to = $month->copy()->endOfMonth();

        return collect(cache()->remember('teach.analytics.'.$from->format('Y-m'), 600, function () use ($from, $to) {
            $teachers = User::where('role', 'instructor')->orderBy('name')->get(['id', 'name', 'designation', 'status']);
            $byTeacher = fn ($q) => $q->join('courses', 'courses.id', '=', 'enrollments.course_id')->groupBy('courses.instructor_id')->selectRaw('courses.instructor_id AS tid, COUNT(*) AS n');

            $courses = DB::table('courses')->whereNotNull('instructor_id')->groupBy('instructor_id')->selectRaw('instructor_id AS tid, COUNT(*) AS n')->pluck('n', 'tid');
            $active = $byTeacher(DB::table('enrollments')->where('enrollments.status', 'approved')
                ->where(fn ($w) => $w->whereNull('enrollments.access_ends_at')->orWhere('enrollments.access_ends_at', '>', now())))->pluck('n', 'tid');
            $newEnrollments = $byTeacher(DB::table('enrollments')->whereIn('enrollments.status', ['approved', 'completed'])
                ->whereBetween('enrollments.created_at', [$from, $to]))->pluck('n', 'tid');
            $classes = DB::table('lessons')->join('modules', 'modules.id', '=', 'lessons.module_id')->join('courses', 'courses.id', '=', 'modules.course_id')
                ->where('lessons.type', 'live')->whereBetween('lessons.live_at', [$from, $to])
                ->groupBy('courses.instructor_id')->selectRaw('courses.instructor_id AS tid, COUNT(*) AS n')->pluck('n', 'tid');
            $uploads = DB::table('lessons')->whereNotNull('created_by')->whereBetween('created_at', [$from, $to])
                ->groupBy('created_by')->selectRaw('created_by AS tid, COUNT(*) AS n')->pluck('n', 'tid');
            $ratings = DB::table('course_reviews')->join('courses', 'courses.id', '=', 'course_reviews.course_id')->where('course_reviews.is_approved', true)
                ->groupBy('courses.instructor_id')->selectRaw('courses.instructor_id AS tid, AVG(course_reviews.rating) AS avg_rating, COUNT(*) AS n')->get()->keyBy('tid');
            $replies = DB::table('discussions')->whereNotNull('parent_id')->whereBetween('created_at', [$from, $to])
                ->groupBy('user_id')->selectRaw('user_id AS tid, COUNT(*) AS n')->pluck('n', 'tid');
            $paid = DB::table('teacher_payouts')->whereDate('month', $from->toDateString())
                ->groupBy('user_id')->selectRaw('user_id AS tid, SUM(amount) AS total')->pluck('total', 'tid');

            return $teachers->map(fn ($t) => [
                'id' => $t->id, 'name' => $t->name, 'designation' => $t->designation, 'status' => $t->status,
                'courses' => (int) ($courses[$t->id] ?? 0), 'students' => (int) ($active[$t->id] ?? 0),
                'new_enrollments' => (int) ($newEnrollments[$t->id] ?? 0), 'classes' => (int) ($classes[$t->id] ?? 0),
                'uploads' => (int) ($uploads[$t->id] ?? 0), 'replies' => (int) ($replies[$t->id] ?? 0),
                'rating' => isset($ratings[$t->id]) ? round((float) $ratings[$t->id]->avg_rating, 1) : null,
                'reviews' => (int) ($ratings[$t->id]->n ?? 0), 'payout' => (float) ($paid[$t->id] ?? 0),
            ])->all();
        }));
    }
}
