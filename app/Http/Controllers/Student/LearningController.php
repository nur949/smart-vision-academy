<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Notice;
use App\Models\Resource;
use App\Support\Uploader;
use Illuminate\Http\Request;

/**
 * Protected LMS. Every request re-checks that the student holds an approved,
 * unexpired enrollment for the course (and batch, for batch-only modules).
 */
class LearningController extends Controller
{
    public function index(Request $request)
    {
        $enrollments = $request->user()->enrollments()->with(['course.category', 'batch'])->latest()->get();
        return view('student.courses', compact('enrollments'));
    }

    public function course(Request $request, Enrollment $enrollment)
    {
        $this->own($request, $enrollment);
        if (! $enrollment->grantsAccess()) {
            return redirect()->route('student.dashboard')->with('error', $enrollment->isExpired() || $enrollment->status === 'expired' ? 'Your access to this course has ended.' : 'Your classes open after the admission team verifies your payment.');
        }
        $course = $enrollment->course;
        $modules = $course->modules()->active()
            ->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))
            ->with(['subject', 'lessons' => fn ($q) => $q->available()->withCount('materials')])->get();
        $lessonIds = $modules->flatMap->lessons->pluck('id');
        $progress = LessonProgress::where('user_id', $request->user()->id)->whereIn('lesson_id', $lessonIds)->get()->keyBy('lesson_id');
        $done = $progress->whereNotNull('completed_at')->count();
        $percent = $lessonIds->count() ? (int) round($done / $lessonIds->count() * 100) : 0;
        $next = $modules->flatMap->lessons->first(fn ($l) => ! ($progress[$l->id]->completed_at ?? null));

        $live = $modules->flatMap->lessons->where('type', 'live')->filter(fn ($l) => $l->live_at && $l->live_at->gt(now()->subHours(2)))->sortBy('live_at')->take(5);
        $exams = Exam::where('is_active', true)->where('course_id', $course->id)->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))->withCount('questions')->latest()->get();
        $myAttempts = $request->user()->attempts()->whereIn('exam_id', $exams->pluck('id'))->get()->groupBy('exam_id');
        $notices = Notice::forEnrollments(collect([$enrollment]))->orderByDesc('is_pinned')->latest()->limit(8)->get();
        $resources = Resource::active()->with('book:id,cover')->where(fn ($q) => $q->where('course_id', $course->id)->orWhere('batch_id', $enrollment->batch_id))->whereIn('access', ['course', 'batch', 'login'])->latest()->get()->filter(fn ($r) => ! $r->accessError($request->user()));

        $discussions = (string) setting('discussion_enabled', '1') === '1'
            ? Discussion::where('course_id', $course->id)->whereNull('parent_id')->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))
                ->where(fn ($q) => $q->where('is_approved', true)->orWhere('user_id', $request->user()->id))
                ->with(['user', 'replies.user'])->orderByDesc('is_pinned')->latest()->paginate(15, ['*'], 'dpage')
            : null;

        $numbers = $this->lectureNumbers($modules);

        return view('student.course', compact('numbers', 'enrollment', 'course', 'modules', 'progress', 'percent', 'next', 'live', 'exams', 'myAttempts', 'notices', 'resources', 'discussions', 'done'));
    }

    public function lesson(Request $request, Lesson $lesson)
    {
        $enrollment = $this->enrollmentFor($request, $lesson);
        $lesson->load(['module.course', 'module.subject', 'exam', 'materials']);
        $mine = LessonProgress::updateOrCreate(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id], ['viewed_at' => now()]);
        $resumeAt = (int) ($mine->position_seconds ?? 0);

        $modules = $enrollment->course->modules()->active()->where(fn ($q) => $q->whereNull('batch_id')->orWhere('batch_id', $enrollment->batch_id))->with(['lessons' => fn ($q) => $q->available()])->get();
        $flat = $modules->flatMap->lessons->values();
        $idx = $flat->search(fn ($l) => $l->id === $lesson->id);
        $prev = $idx > 0 ? $flat[$idx - 1] : null;
        $next = $idx !== false && $idx < $flat->count() - 1 ? $flat[$idx + 1] : null;
        $progress = LessonProgress::where('user_id', $request->user()->id)->whereIn('lesson_id', $flat->pluck('id'))->whereNotNull('completed_at')->pluck('lesson_id')->all();

        $number = $this->lectureNumbers($modules)[$lesson->id] ?? null;

        return view('student.lesson', compact('lesson', 'enrollment', 'modules', 'prev', 'next', 'progress', 'resumeAt', 'number'));
    }

    public function complete(Request $request, Lesson $lesson)
    {
        $this->enrollmentFor($request, $lesson);
        $p = LessonProgress::firstOrNew(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id]);
        $p->completed_at = $request->boolean('undo') ? null : now();
        $p->viewed_at = $p->viewed_at ?? now();
        $p->save();
        if ($p->completed_at) {
            \App\Services\Engagement::lessonCompleted($request->user(), $lesson);
        }
        if ($request->expectsJson()) {
            return response()->json(['completed' => (bool) $p->completed_at]);
        }
        return back()->with('success', $p->completed_at ? 'Marked as complete.' : 'Marked as not complete.');
    }

    /** Video resume point, saved every few seconds by the player. */
    public function position(Request $request, Lesson $lesson)
    {
        $this->enrollmentFor($request, $lesson);
        $sec = max(0, min(36000, (int) $request->input('seconds')));
        LessonProgress::updateOrCreate(['user_id' => $request->user()->id, 'lesson_id' => $lesson->id], ['position_seconds' => $sec]);
        return response()->json(['ok' => true]);
    }

    /** Stream a protected lecture material (lecture sheet, practice sheet). */
    public function material(Request $request, \App\Models\LessonMaterial $material)
    {
        $lesson = $material->lesson;
        abort_unless($lesson && $material->isApproved(), 404);
        $this->enrollmentFor($request, $lesson);
        if (! $material->file && $material->url) {
            return redirect()->away($material->url);
        }
        $abs = Uploader::absolute($material->file);
        abort_unless($abs, 404);
        if ($request->boolean('download') && $material->allow_download) {
            return response()->download($abs, \Illuminate\Support\Str::slug($material->title).'.'.pathinfo($abs, PATHINFO_EXTENSION));
        }
        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    /** Lecture number per module: video and live lessons count as lectures, in order. */
    protected function lectureNumbers($modules): array
    {
        $out = [];
        foreach ($modules as $m) {
            $n = 0;
            foreach ($m->lessons as $l) {
                if (in_array($l->type, ['video', 'live'], true)) {
                    $out[$l->id] = ++$n;
                }
            }
        }
        return $out;
    }

    /** Stream a protected lesson file (inline unless downloads are allowed). */
    public function file(Request $request, Lesson $lesson)
    {
        $this->enrollmentFor($request, $lesson);
        $abs = Uploader::absolute($lesson->file);
        abort_unless($abs, 404);
        if ($request->boolean('download') && $lesson->allow_download) {
            return response()->download($abs, \Illuminate\Support\Str::slug($lesson->title).'.'.pathinfo($abs, PATHINFO_EXTENSION));
        }
        return response()->file($abs, ['Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function post(Request $request, Enrollment $enrollment)
    {
        $this->own($request, $enrollment);
        abort_unless($enrollment->grantsAccess() && (string) setting('discussion_enabled', '1') === '1', 403);
        $data = $request->validate(['body' => 'required|string|min:2|max:3000', 'parent_id' => 'nullable|integer']);
        $parent = $data['parent_id'] ?? null ? Discussion::where('course_id', $enrollment->course_id)->find($data['parent_id']) : null;
        $approved = (string) setting('discussion_requires_approval', '0') !== '1';
        Discussion::create([
            'course_id' => $enrollment->course_id, 'batch_id' => $enrollment->batch_id, 'user_id' => $request->user()->id,
            'parent_id' => $parent?->id, 'body' => clean_dashes(strip_tags($data['body'])), 'is_approved' => $approved,
        ]);
        return redirect()->to(route('student.courses.show', $enrollment).'#discussion')->with('success', $approved ? 'Posted.' : 'Posted. It will appear after a moderator approves it.');
    }

    protected function own(Request $request, Enrollment $enrollment): void
    {
        abort_unless($enrollment->user_id === $request->user()->id, 404);
    }

    protected function enrollmentFor(Request $request, Lesson $lesson): Enrollment
    {
        abort_unless($lesson->isAvailable(), 404);
        $module = $lesson->module;
        abort_unless($module && $module->is_active, 404);
        $enrollment = $request->user()->activeEnrollments()->where('course_id', $module->course_id)
            ->when($module->batch_id, fn ($q) => $q->where('batch_id', $module->batch_id))->latest('id')->first();
        abort_unless($enrollment, 403, 'This lesson is only for approved students of the course.');
        return $enrollment;
    }
}
