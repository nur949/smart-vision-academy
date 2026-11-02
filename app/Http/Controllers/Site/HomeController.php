<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\CareerPost;
use App\Models\Category;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Notice;
use App\Models\Programme;
use App\Models\Resource;
use App\Models\Slider;
use App\Models\Stat;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\Training;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function home()
    {
        $courseWith = ['category.parent', 'instructor'];
        $groups = Category::active()->ofType('course')->whereNull('parent_id')->with(['children' => fn ($q) => $q->active()])->ordered()->get();
        foreach ($groups as $g) {
            $g->setRelation('homeCourses', Course::active()->with($courseWith)
                ->whereIn('category_id', $g->children->pluck('id')->push($g->id))
                ->orderByDesc('is_featured')->ordered()->limit(8)->get());
        }
        $programmes = Programme::active()->with(['subjects' => fn ($q) => $q->active()])->ordered()->get();
        foreach ($programmes as $p) {
            $p->setRelation('homeCourses', Course::active()->with($courseWith)
                ->where(fn ($q) => $q->where('programme_id', $p->id)->orWhereIn('subject_id', $p->subjects->pluck('id')))
                ->ordered()->limit(3)->get());
        }
        return view('site.home', [
            'groups' => $groups,
            'programmes' => $programmes->filter(fn ($p) => $p->subjects->isNotEmpty() || $p->homeCourses->isNotEmpty())->values(),
            'courses' => Course::active()->with($courseWith)->orderByDesc('is_featured')->ordered()->limit(8)->get(),
            'tests' => Exam::where('is_active', true)->where('access', 'public')->withCount('questions')
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
                ->orderByDesc('is_featured')->latest()->limit(8)->get(),
            'books' => Book::active()->orderByDesc('is_featured')->ordered()->limit(10)->get(),
            'notices' => Notice::current()->orderByDesc('is_pinned')->orderByDesc('publish_at')->latest()->limit(6)->get(),
            'ticker' => Notice::current()->orderByDesc('is_pinned')->latest()->limit(8)->get(['title', 'slug', 'category']),
            'gkAffairs' => \App\Models\GkAffair::published()->latestFirst()->limit(6)->get(),
            'stats' => Stat::active()->ordered()->get(),
            'faculty' => TeamMember::active()->where('group', 'faculty')->ordered()->limit(4)->get(),
            'stories' => Testimonial::active()->ordered()->limit(10)->get(),
            'resources' => Resource::listed()->orderByDesc('is_featured')->latest()->limit(8)->get(),
            'career' => CareerPost::active()->orderByDesc('is_featured')->ordered()->limit(2)->get(),
            'training' => Training::active()->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '>', now()))->orderBy('starts_at')->first(),
            'slides' => Slider::active()->with('course')->ordered()->get(),
            'heroLive' => \App\Models\Lesson::with('module.course')->where('type', 'live')->where('is_active', true)->where('live_at', '>=', now())->orderBy('live_at')->first(),
            'heroExam' => Exam::where('is_active', true)->where('access', 'public')->withCount('attempts')->orderByDesc('attempts_count')->latest()->first(),
            'heroCourse' => Course::active()->whereNotNull('seats')->orderByDesc('is_featured')->ordered()->first(),
            'partners' => \App\Models\Partner::active()->orderBy('sort_order')->get(),
            'batches' => \App\Models\Batch::with('course:id,title,slug')->where('is_active', true)->where('is_open', true)
                ->whereHas('course', fn ($c) => $c->where('is_active', true))
                ->where(fn ($q) => $q->whereNull('start_date')->orWhere('start_date', '>=', now()->subDays(7)->toDateString()))
                ->orderByRaw('start_date IS NULL')->orderBy('start_date')->limit(4)->get(),
            // Live counts for the quick-access tiles; ten minutes stale is fine for a homepage.
            'quick' => \Illuminate\Support\Facades\Cache::remember('home_quick_counts', 600, fn () => [
                'courses' => Course::active()->count(),
                'papers' => \App\Models\Paper::listed()->count(),
                'tests' => Exam::where('is_active', true)->whereIn('access', ['public', 'login'])->count(),
                'books' => Book::active()->count(),
                'trainings' => Training::active()->count(),
                'resources' => Resource::listed()->count(),
            ]),
            'sampleQ' => \App\Models\Question::where('type', 'mcq')->where('is_active', true)->whereNotNull('explanation')->where('track', 'admission')->inRandomOrder()->first(),
        ]);
    }

    public function search(Request $request)
    {
        $q = trim((string) $request->get('q'));
        $results = ['courses' => collect(), 'books' => collect(), 'exams' => collect(), 'resources' => collect(), 'notices' => collect()];
        if (mb_strlen($q) >= 2) {
            $like = "%{$q}%";
            $results = [
                'courses' => Course::active()->with('category.parent')->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('code', 'like', $like))->limit(9)->get(),
                'books' => Book::active()->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('author', 'like', $like)->orWhere('isbn', 'like', $like))->limit(10)->get(),
                'exams' => Exam::where('is_active', true)->whereIn('access', ['public', 'login'])->withCardTotals()->where('title', 'like', $like)->limit(6)->get(),
                'resources' => Resource::listed()->with('book:id,cover')->where('title', 'like', $like)->limit(6)->get(),
                'notices' => Notice::current()->where('title', 'like', $like)->limit(6)->get(),
            ];
        }
        $total = collect($results)->sum(fn ($r) => $r->count());
        return view('site.search', compact('q', 'results', 'total'));
    }
}
