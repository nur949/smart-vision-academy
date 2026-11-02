<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Course;
use App\Models\PaymentMethod;
use App\Models\Programme;
use App\Services\Admissions;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    /** All course fees on one page, grouped by coaching category. */
    public function fees()
    {
        $groups = \App\Models\Category::active()->ofType('course')->whereNull('parent_id')->with(['children' => fn ($q) => $q->active()])->ordered()->get();
        foreach ($groups as $g) {
            $g->setRelation('feeCourses', Course::active()->whereIn('category_id', $g->children->pluck('id')->push($g->id))->ordered()->get());
        }
        return view('site.courses.fees', ['groups' => $groups->filter(fn ($g) => $g->feeCourses->isNotEmpty())->values()]);
    }

    public function index(Request $request)
    {
        $query = Course::active()->with(['category.parent', 'instructor']);
        $category = $request->filled('category') ? Category::ofType('course')->where('slug', $request->get('category'))->first() : null;
        if ($category) {
            $query->whereIn('category_id', $category->familyIds());
        }
        $programme = $request->filled('programme') ? Programme::where('slug', $request->get('programme'))->first() : null;
        if ($programme) {
            $query->where('programme_id', $programme->id);
        }
        if ($request->filled('year')) {
            $query->where('academic_year_id', (int) $request->get('year'));
        }
        if ($request->filled('subject')) {
            $query->where('subject_id', (int) $request->get('subject'));
        }
        if ($m = $request->get('mode')) {
            match ($m) {
                'online' => $query->whereIn('mode', ['online', 'hybrid']),
                'offline' => $query->whereIn('mode', ['offline', 'hybrid']),
                default => null,
            };
        }
        if ($price = $request->get('price')) {
            match ($price) {
                'free' => $query->where('fee', 0),
                'paid' => $query->where('fee', '>', 0),
                default => null,
            };
        }
        if (isset(Course::LEVELS[$level = (string) $request->get('level')])) {
            $query->where('level', $level);
        }
        if ($band = Course::DURATIONS[(string) $request->get('duration')] ?? null) {
            $query->whereBetween('duration_months', [$band[1], $band[2]]);
        }
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('title_bn', 'like', "%$q%")->orWhere('excerpt', 'like', "%$q%")->orWhere('code', 'like', "%$q%"));
        }
        match ($request->get('sort')) {
            'price_low' => $query->orderByRaw('COALESCE(discount_fee, fee) asc'),
            'price_high' => $query->orderByRaw('COALESCE(discount_fee, fee) desc'),
            'newest' => $query->latest(),
            default => $query->orderByDesc('is_featured')->ordered(),
        };
        $courses = $query->paginate(12)->withQueryString();

        $groups = Category::active()->ofType('course')->whereNull('parent_id')->withCount(['courses' => fn ($c) => $c->where('is_active', true)])->with(['children' => fn ($q) => $q->active()->withCount(['courses' => fn ($c) => $c->where('is_active', true)])])->ordered()->get();
        $allCount = Course::active()->count();
        $programmes = Programme::active()->with(['years', 'subjects' => fn ($q) => $q->active()])->ordered()->get();

        return view('site.courses.index', compact('courses', 'groups', 'programmes', 'category', 'programme', 'allCount'));
    }

    public function show(string $slug)
    {
        // Duplicate courses were folded into one; old links keep working.
        $merged = Course::where('slug', $slug)->where('is_active', false)->whereNotNull('merged_into_id')->with('mergedInto:id,slug,is_active')->first();
        if ($merged?->mergedInto?->is_active) {
            return redirect()->route('courses.show', $merged->mergedInto->slug, 301);
        }

        $course = Course::active()->where('slug', $slug)->with([
            'category.parent', 'programme', 'year', 'subject', 'instructor',
            'openBatches', 'bundledBook', 'modules' => fn ($q) => $q->active()->whereNull('batch_id')->with(['subject', 'lessons' => fn ($l) => $l->active()->withCount('materials')]),
        ])->firstOrFail();

        $enrollment = auth()->user()?->enrollments()->where('course_id', $course->id)->latest()->first();
        $related = Course::active()->where('id', '!=', $course->id)->where('category_id', $course->category_id)->with('category.parent')->limit(3)->get();
        $books = $course->books()->active()->limit(4)->get();
        $exams = $course->exams()->where('is_active', true)->where('access', 'public')->withCount('questions')->limit(3)->get();

        $reviews = $course->reviews()->limit(10)->get();
        $rating = $reviews->isNotEmpty() ? round($reviews->avg('rating'), 1) : null;
        $enrolledCount = $course->enrolledCount();
        $myReview = auth()->id() ? \App\Models\CourseReview::where('course_id', $course->id)->where('user_id', auth()->id())->first() : null;

        return view('site.courses.show', compact('course', 'enrollment', 'related', 'books', 'exams', 'reviews', 'rating', 'enrolledCount', 'myReview'));
    }

    /** Enrolled students can leave one review; it appears after approval. */
    public function review(Request $request, string $slug)
    {
        $course = Course::active()->where('slug', $slug)->firstOrFail();
        $user = $request->user();
        $enrolled = $user->enrollments()->where('course_id', $course->id)->whereIn('status', ['approved', 'completed', 'expired'])->exists();
        abort_unless($enrolled, 403, __('Only enrolled students can review this course.'));
        $data = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'body' => 'required|string|min:10|max:1000',
            'display_mode' => 'nullable|in:'.implode(',', array_keys(\App\Models\CourseReview::DISPLAY_MODES)),
        ]);
        \App\Models\CourseReview::updateOrCreate(
            ['course_id' => $course->id, 'user_id' => $user->id],
            ['name' => $user->name, 'rating' => $data['rating'], 'body' => clean_dashes($data['body']), 'is_approved' => false, 'is_verified' => $enrolled, 'display_mode' => $data['display_mode'] ?? 'full']
        );
        return back()->with('success', __('Thank you. Your review will appear after approval.'));
    }

    public function enroll(Request $request, string $slug)
    {
        $course = Course::active()->where('slug', $slug)->with('openBatches')->firstOrFail();
        $user = $request->user();
        if ($user->isStaff()) {
            return redirect()->route('courses.show', $slug)->with('error', __('Staff accounts cannot enroll. Use a student account.'));
        }
        if ($existing = Admissions::open($user->id, $course->id)) {
            if ($existing->status === 'unpaid') {
                return redirect()->route('payment.enrollment', $existing);
            }
            return $existing->isEditable()
                ? redirect()->route('student.enrollments.edit', $existing)->with('status', __('You already applied for this course. You can update your payment details here.'))
                : redirect()->route('student.courses.show', $existing);
        }
        if (! $course->isOpen()) {
            return redirect()->route('courses.show', $slug)->with('error', __('Admission for this course is closed right now.'));
        }
        $methods = PaymentMethod::for('courses');
        $branches = \App\Models\Branch::active()->ordered()->get();
        return view('site.courses.enroll', compact('course', 'user', 'methods', 'branches'));
    }

    public function submitEnroll(Request $request, string $slug)
    {
        $course = Course::active()->where('slug', $slug)->firstOrFail();
        $enrollment = Admissions::apply($request->user(), $course, $request->except('payment_proof'), $request->file('payment_proof'));
        if ($enrollment->status === 'unpaid') {
            return redirect()->route('payment.enrollment', $enrollment);
        }
        return redirect()->route('student.dashboard')->with('success', "Application {$enrollment->enrollment_no} submitted. We will verify your payment and open your classes soon.");
    }
}
