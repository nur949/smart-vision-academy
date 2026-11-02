<?php

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CourseAnnouncement;
use App\Models\Discussion;
use App\Notifications\StudentNotice;
use App\Services\TeacherStats;
use App\Services\TeachNotifier;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\Rule;

/** Student progress, doubt replies and course announcements for the teacher's courses. */
class StudentController extends Controller
{
    use ScopesToTeacher;

    public function progress(Request $request)
    {
        $courses = $this->ownCourseOptions($request);
        $course = $courses->has((int) $request->get('course')) ? Course::find((int) $request->get('course')) : Course::find($courses->keys()->first());
        $rows = $course ? TeacherStats::progress($course) : collect();
        $filter = $request->get('show');
        if ($filter === 'behind') {
            $rows = $rows->filter(fn ($r) => $r['quiet'] || $r['behind']);
        } elseif ($filter === 'active') {
            $rows = $rows->reject(fn ($r) => $r['quiet']);
        }
        if ($batch = (int) $request->get('batch')) {
            $rows = $rows->where('batch_id', $batch);
        }
        $page = LengthAwarePaginator::resolveCurrentPage();
        $students = new LengthAwarePaginator($rows->forPage($page, 50)->values(), $rows->count(), 50, $page, ['path' => $request->url(), 'query' => $request->query()]);
        $batches = $course ? $course->batches()->pluck('name', 'id') : collect();
        $cohort = $course ? (int) TeacherStats::progress($course)->avg('percent') : 0;

        return view('teach.students', compact('courses', 'course', 'students', 'batches', 'cohort'));
    }

    public function doubts(Request $request)
    {
        $me = $request->user();
        $answered = $request->get('show') === 'answered';
        $query = $answered
            ? Discussion::forStaff($me)->whereNull('parent_id')->whereHas('replies', fn ($r) => $r->where('user_id', $me->id))
            : TeacherStats::unansweredDoubts($me);
        $doubts = $query->with(['user:id,name', 'course:id,title', 'batch:id,name', 'replies.user:id,name,role'])
            ->when((int) $request->get('course'), fn ($q, $c) => $q->where('course_id', $c))
            ->latest()->paginate(15)->withQueryString();
        $courses = $this->ownCourseOptions($request);
        $open = TeacherStats::unansweredDoubts($me)->count();

        return view('teach.doubts', compact('doubts', 'courses', 'answered', 'open'));
    }

    public function reply(Request $request, Discussion $discussion)
    {
        abort_unless($discussion->parent_id === null && Discussion::forStaff($request->user())->whereKey($discussion->id)->exists(), 404);
        $data = $request->validate(['body' => 'required|string|min:2|max:3000']);
        Discussion::create([
            'course_id' => $discussion->course_id, 'batch_id' => $discussion->batch_id, 'user_id' => $request->user()->id,
            'parent_id' => $discussion->id, 'body' => clean_dashes(strip_tags($data['body'])), 'is_approved' => true,
        ]);
        if ($discussion->user && $discussion->user_id !== $request->user()->id) {
            $discussion->user->notify(new StudentNotice('Your question has a reply', $request->user()->name.' replied in the course discussion.',
                TeachNotifier::courseUrl($discussion->user_id, $discussion->course_id).'#discussion', 'info'));
        }
        ActivityLog::record('teach.reply', $discussion, 'Replied to a student question');

        return back()->with('success', __('Reply posted.'));
    }

    public function announcements(Request $request)
    {
        $announcements = CourseAnnouncement::forStaff($request->user())->with(['course:id,title', 'batch:id,name', 'author:id,name'])
            ->latest()->paginate(15);
        $courses = $this->ownCourseOptions($request);
        $batches = Batch::whereIn('course_id', $courses->keys())->orderBy('name')->get(['id', 'name', 'course_id']);

        return view('teach.announcements', compact('announcements', 'courses', 'batches'));
    }

    public function storeAnnouncement(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::in($this->ownCourseOptions($request)->keys()->all())],
            'batch_id' => ['nullable', 'integer', Rule::exists('batches', 'id')->where('course_id', (int) $request->input('course_id'))],
            'title' => 'required|string|max:200',
            'body' => 'required|string|max:3000',
            'published_at' => 'nullable|date',
        ]);
        $announcement = CourseAnnouncement::create([
            'course_id' => $data['course_id'], 'batch_id' => $data['batch_id'] ?? null, 'user_id' => $request->user()->id,
            'title' => clean_dashes(strip_tags(trim($data['title']))), 'body' => clean_dashes(strip_tags(trim($data['body']))),
            'published_at' => $data['published_at'] ?? now(),
        ]);
        ActivityLog::record('teach.announcement', $announcement, 'Posted announcement '.$announcement->title);

        $sent = $request->boolean('notify') && $announcement->published_at->lte(now()) ? TeachNotifier::announcement($announcement) : 0;

        return back()->with('success', $sent ? __('Announcement posted. :n students notified.', ['n' => num($sent)]) : __('Announcement saved.'));
    }

    public function destroyAnnouncement(Request $request, CourseAnnouncement $announcement)
    {
        abort_unless(CourseAnnouncement::forStaff($request->user())->whereKey($announcement->id)->exists(), 404);
        ActivityLog::record('teach.announcement.delete', $announcement, 'Deleted announcement '.$announcement->title);
        $announcement->delete();

        return back()->with('success', __('Announcement deleted.'));
    }
}
