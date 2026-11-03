<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\Enrollment;
use App\Models\TeamMember;
use Illuminate\Http\Request;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $teachers = TeamMember::publicProfiles()->ordered()->get();
        $subjects = $teachers->flatMap->subjectList()->unique()->sort()->values();

        $subject = (string) $request->get('subject');
        $q = trim((string) $request->get('q'));
        $shown = $teachers
            ->when($subject !== '', fn ($c) => $c->filter(fn ($t) => in_array($subject, $t->subjectList(), true)))
            ->when($q !== '', fn ($c) => $c->filter(fn ($t) => mb_stripos($t->name.' '.$t->designation.' '.$t->subjects.' '.$t->qualification, $q) !== false))
            ->values();

        $courseCounts = $this->courseCounts($teachers->pluck('user_id')->filter()->all());

        return view('site.teachers.index', compact('teachers', 'shown', 'subjects', 'subject', 'q', 'courseCounts'));
    }

    public function show(string $slug)
    {
        $teacher = TeamMember::publicProfiles()->where('slug', $slug)->firstOrFail();

        $courses = collect();
        $stats = ['courses' => 0, 'students' => 0, 'rating' => null, 'reviews' => 0];
        $reviews = collect();
        if ($teacher->user_id) {
            $courses = Course::active()->with(['category.parent', 'instructor'])
                ->where(fn ($w) => $w->where('instructor_id', $teacher->user_id)
                    ->orWhereHas('batches', fn ($b) => $b->where('instructor_id', $teacher->user_id)))
                ->orderByDesc('is_featured')->ordered()->get();
            $ids = $courses->pluck('id');
            if ($ids->isNotEmpty()) {
                $rating = CourseReview::whereIn('course_id', $ids)->where('is_approved', true)->selectRaw('COUNT(*) as n, AVG(rating) as avg')->first();
                $stats = [
                    'courses' => $courses->count(),
                    'students' => Enrollment::whereIn('course_id', $ids)->whereIn('status', ['approved', 'completed'])->distinct()->count('user_id'),
                    'rating' => $rating->n ? round((float) $rating->avg, 1) : null,
                    'reviews' => (int) $rating->n,
                ];
                $reviews = CourseReview::with(['course:id,title,title_bn,slug', 'user:id,name,avatar'])->whereIn('course_id', $ids)
                    ->where('is_approved', true)->where('body', '!=', '')->latest()->limit(4)->get();
            }
        }

        $others = TeamMember::publicProfiles()->where('id', '!=', $teacher->id)->ordered()->limit(4)->get();

        return view('site.teachers.show', compact('teacher', 'courses', 'stats', 'reviews', 'others'));
    }

    /** Active courses per instructor account, for the cards on the list page. */
    private function courseCounts(array $userIds): array
    {
        if (! $userIds) {
            return [];
        }

        return Course::active()->whereIn('instructor_id', $userIds)
            ->selectRaw('instructor_id, COUNT(*) as n')->groupBy('instructor_id')->pluck('n', 'instructor_id')->all();
    }
}
