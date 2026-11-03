<?php

namespace App\Http\Controllers\Teach;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\TeacherPayout;
use App\Services\TeacherStats;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    public function dashboard(Request $request)
    {
        $me = $request->user();
        $courses = TeacherStats::courses($me);

        $live = Lesson::forStaff($me)->with('module.course:id,title')->where('type', 'live')->where('is_active', true)
            ->whereBetween('live_at', [now()->subHours(2), now()->addDays(7)])->orderBy('live_at')->limit(10)->get();
        $today = $live->filter(fn ($l) => $l->live_at->isToday());
        $upcoming = $live->reject(fn ($l) => $l->live_at->isToday());

        // Only courses with learners can have anyone falling behind; alphabetical order used to skip them.
        $progress = $courses->where('students_count', '>', 0)->sortByDesc('students_count')->take(8)->flatMap(fn ($c) => TeacherStats::progress($c)->map(fn ($r) => $r + ['course' => $c->title]));
        $active = $progress->filter(fn ($r) => ! $r['quiet'])->sortByDesc('last_at')->take(6);
        $behind = $progress->filter(fn ($r) => $r['quiet'] || $r['behind'])->sortBy('percent')->take(6);

        $stats = [
            'courses' => $courses->count(),
            'students' => $courses->sum('students_count'),
            'doubts' => TeacherStats::unansweredDoubts($me)->count(),
            'rating' => $courses->sum('reviews_count') ? round($courses->sum(fn ($c) => $c->reviews_avg_rating * $c->reviews_count) / $courses->sum('reviews_count'), 1) : null,
            'pending' => Lesson::forStaff($me)->pendingReview()->count(),
        ];

        return view('teach.dashboard', compact('courses', 'today', 'upcoming', 'active', 'behind', 'stats'));
    }

    public function payouts(Request $request)
    {
        $payouts = TeacherPayout::where('user_id', $request->user()->id)->orderByDesc('month')->paginate(24);
        $totals = TeacherPayout::where('user_id', $request->user()->id)->groupBy('status')->selectRaw('status, SUM(amount) AS total')->pluck('total', 'status');

        return view('teach.payouts', compact('payouts', 'totals'));
    }
}
