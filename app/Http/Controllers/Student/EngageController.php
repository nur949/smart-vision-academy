<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\CourseCertificate;
use App\Models\Lesson;
use App\Models\LessonNote;
use App\Models\StudyDay;
use App\Models\User;
use App\Services\Badges;
use App\Services\CourseCertificates;
use App\Services\Streak;
use App\Services\Xp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Achievements, course certificates, study streak, XP league and lesson notes. */
class EngageController extends Controller
{
    public function achievements(Request $request)
    {
        $user = $request->user();
        // Catch up on anything earned before badges existed or outside the hooked actions.
        Badges::evaluate($user);
        CourseCertificates::checkUser($user);

        $badges = Badges::progressFor($user);
        $enrollments = $user->enrollments()->whereIn('status', ['approved', 'completed'])->with('course:id,title')->latest()->get();
        $certificates = CourseCertificate::where('user_id', $user->id)->with('course:id,title')->latest('issued_at')->get()->keyBy('enrollment_id');
        $streak = Streak::stats($user);

        return view('student.engage.achievements', compact('badges', 'enrollments', 'certificates', 'streak'));
    }

    public function certificate(Request $request, CourseCertificate $certificate)
    {
        abort_unless($certificate->user_id === $request->user()->id, 404);

        return view('student.engage.certificate', ['cert' => $certificate->load('course', 'enrollment.batch')]);
    }

    /** This week's race in the student's league, the league ladder and how XP is earned. */
    public function league(Request $request)
    {
        $user = $request->user();
        $me = Xp::summary($user);
        $race = Xp::race($me['league']['key']);
        $top = array_slice($race['rows'], 0, 50);
        $people = User::whereIn('id', array_column($top, 'user_id'))->get(['id', 'name', 'avatar'])->keyBy('id');
        $recent = DB::table('xp_events')->where('user_id', $user->id)->latest('created_at')->limit(10)->get();

        return view('student.engage.league', compact('me', 'top', 'people', 'recent'));
    }

    public function streak(Request $request)
    {
        $user = $request->user();
        $stats = Streak::stats($user);
        $from = Streak::today()->subMonths(11)->startOfMonth();
        $days = StudyDay::where('user_id', $user->id)->where('date', '>=', $from->toDateString())
            ->pluck('date')->map(fn ($d) => substr((string) $d, 0, 10))->flip();
        $months = collect(range(0, 11))->map(fn ($i) => $from->copy()->addMonths($i))->reverse()->values();

        return view('student.engage.streak', compact('stats', 'days', 'months'));
    }

    public function notes(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'type' => ['nullable', Rule::in(array_keys(LessonNote::TYPES))]]);
        $q = trim((string) ($data['q'] ?? ''));
        $notes = LessonNote::where('user_id', $request->user()->id)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('body', 'like', '%'.addcslashes($q, '%_\\').'%')
                ->orWhereHas('lesson', fn ($l) => $l->where('title', 'like', '%'.addcslashes($q, '%_\\').'%'))))
            ->when($data['type'] ?? null, fn ($w, $t) => $w->where('type', $t))
            ->with(['lesson:id,title,module_id', 'lesson.module:id,title,course_id', 'lesson.module.course:id,title'])
            ->orderBy('lesson_id')->orderByRaw('at_seconds IS NULL, at_seconds')->orderBy('id')
            ->limit(1000)->get();
        $grouped = $notes->groupBy(fn ($n) => $n->lesson?->module?->course?->title ?? __('Other'))
            ->map(fn ($c) => $c->groupBy('lesson_id'));

        $view = $request->routeIs('student.notes.print') ? 'student.engage.notes-print' : 'student.engage.notes';

        return view($view, compact('grouped', 'q') + ['type' => $data['type'] ?? null, 'total' => $notes->count()]);
    }

    public function storeNote(Request $request, Lesson $lesson)
    {
        $this->lessonAccess($request, $lesson);
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(LessonNote::TYPES))],
            'at_seconds' => 'nullable|integer|min:0|max:36000',
            'body' => 'required_if:type,note|nullable|string|max:1000',
        ]);
        abort_if(LessonNote::where('user_id', $request->user()->id)->where('lesson_id', $lesson->id)->count() >= 300, 422, __('You have reached the note limit for this lesson.'));
        $note = LessonNote::create([
            'user_id' => $request->user()->id, 'lesson_id' => $lesson->id, 'type' => $data['type'],
            'at_seconds' => $data['at_seconds'] ?? null,
            'body' => isset($data['body']) ? clean_dashes(strip_tags(trim($data['body']))) : null,
        ]);

        return response()->json(['note' => $note->toClient()], 201);
    }

    public function destroyNote(Request $request, LessonNote $note)
    {
        abort_unless($note->user_id === $request->user()->id, 404);
        $note->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', __('Note deleted.'));
    }

    /** Same rule as the lesson page: an approved, unexpired enrollment for the lesson's course and batch. */
    private function lessonAccess(Request $request, Lesson $lesson): void
    {
        abort_unless($lesson->isAvailable(), 404);
        $module = $lesson->module;
        abort_unless($module && $module->is_active, 404);
        $ok = $request->user()->activeEnrollments()->where('course_id', $module->course_id)
            ->when($module->batch_id, fn ($q) => $q->where('batch_id', $module->batch_id))->exists();
        abort_unless($ok, 403);
    }
}
