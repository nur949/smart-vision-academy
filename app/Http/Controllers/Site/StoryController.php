<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseReview;
use App\Models\ResultStat;
use App\Models\SuccessEntry;
use App\Models\Testimonial;
use App\Models\VideoReview;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Student success: written stories, video reviews, course reviews, the passed
 * students gallery, a year-wise timeline and the published result numbers.
 */
class StoryController extends Controller
{
    private const ENROLLED = ['approved', 'completed', 'expired'];

    private const W = 640;
    private const H = 260;
    private const PAD_L = 44;
    private const PAD_R = 12;
    private const PAD_T = 22;
    private const PAD_B = 34;

    public function index(Request $request)
    {
        $courseId = $request->integer('course') ?: null;
        $exam = array_key_exists((string) $request->get('exam'), SuccessEntry::EXAMS) ? $request->get('exam') : null;
        $group = $request->get('group') === 'batch' ? 'batch' : 'exam';

        $testimonials = $courseId || $exam ? collect() : Testimonial::active()->ordered()->get();

        $videos = VideoReview::approved()->with('course:id,title,slug')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->when($exam, fn ($q) => $q->where('exam', $exam))
            ->ordered()->limit(24)->get();
        $videoGroups = $videos->groupBy(fn ($v) => $group === 'batch' ? ($v->batch ?: __('Other batches')) : ($v->examLabel() ? __($v->examLabel()) : __('Course reviews')));

        $reviews = CourseReview::where('is_approved', true)->with('course:id,title,slug')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->latest()->paginate(12, ['*'], 'rpage')->withQueryString();

        $courses = $this->filterCourses();

        return view('site.stories.index', compact('testimonials', 'videos', 'videoGroups', 'reviews', 'courses', 'courseId', 'exam', 'group'));
    }

    public function success(Request $request)
    {
        $years = SuccessEntry::years();
        $year = in_array($request->integer('year'), $years, true) ? $request->integer('year') : null;
        $exam = array_key_exists((string) $request->get('exam'), SuccessEntry::EXAMS) ? $request->get('exam') : null;
        $courseId = $request->integer('course') ?: null;
        $filtered = $year || $exam || $courseId;

        $entries = SuccessEntry::active()->with('course:id,title,slug')
            ->when($year, fn ($q) => $q->where('year', $year))
            ->when($exam, fn ($q) => $q->where('exam', $exam))
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))
            ->orderByDesc('year')->orderByDesc('is_featured')
            ->orderByRaw('merit_position is null')->orderBy('merit_position')
            ->ordered()->paginate(24)->withQueryString();

        $whereNow = $filtered || $entries->currentPage() > 1 ? collect() : SuccessEntry::active()
            ->whereNotNull('current_institution')->latest('updated_at')->limit(8)->get();

        $courses = $this->filterCourses();
        $alumniUrl = $this->alumniUrl();

        return view('site.stories.success', compact('entries', 'whereNow', 'years', 'year', 'exam', 'courseId', 'courses', 'filtered', 'alumniUrl'));
    }

    public function timeline()
    {
        // The cache store does not unserialize objects, so keep plain attributes and hydrate them back.
        $cached = cache()->remember('stories.timeline', 600, fn () => SuccessEntry::active()
            ->where('year', '>=', SuccessEntry::FIRST_YEAR)
            ->orderByDesc('is_featured')->orderByRaw('merit_position is null')->orderBy('merit_position')->ordered()
            ->get()->groupBy('year')
            ->map(fn ($rows) => ['count' => $rows->count(), 'top' => $rows->take(6)->map->getAttributes()->values()->all()])
            ->all());
        $byYear = collect($cached)->map(fn ($y) => ['count' => $y['count'], 'top' => SuccessEntry::hydrate($y['top'])]);

        return view('site.stories.timeline', ['byYear' => $byYear, 'years' => SuccessEntry::years()]);
    }

    public function results()
    {
        $rows = ResultStat::hydrate(cache()->remember('stories.results', 600, fn () => ResultStat::active()
            ->orderByDesc('year')->orderBy('sort_order')->orderBy('exam')->get()->map->getAttributes()->all()));

        $byYear = $rows->groupBy('year')->sortKeys()->map(fn ($r, $y) => [
            'year' => (int) $y,
            'appeared' => (int) $r->sum('appeared'),
            'passed' => (int) $r->sum('passed'),
            'govt' => $r->whereNotNull('govt_job_count')->isEmpty() ? null : (int) $r->sum('govt_job_count'),
        ])->map(fn ($y) => $y + ['rate' => $y['appeared'] ? round($y['passed'] / $y['appeared'] * 100, 1) : 0])->values();

        $totals = [
            'appeared' => (int) $rows->sum('appeared'),
            'passed' => (int) $rows->sum('passed'),
            'govt' => (int) $rows->sum('govt_job_count'),
            'merit' => (int) $rows->sum('merit_top10'),
        ];
        $totals['rate'] = $totals['appeared'] ? round($totals['passed'] / $totals['appeared'] * 100, 1) : null;

        $rateChart = $byYear->isEmpty() ? null : $this->rateChart($byYear->all());
        $countChart = $byYear->isEmpty() ? null : $this->countChart($byYear->all());

        return view('site.stories.results', compact('rows', 'byYear', 'totals', 'rateChart', 'countChart'));
    }

    public function shareForm(Request $request)
    {
        abort_if($request->user()->isStaff(), 403, __('Use a student account to share a result.'));

        return view('site.stories.share', [
            'courses' => $this->studentCourses($request),
            'years' => SuccessEntry::years(),
            'pending' => SuccessEntry::where('user_id', $request->user()->id)->where('is_active', false)->count(),
        ]);
    }

    public function share(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        $courseIds = $this->studentCourses($request)->pluck('id')->all();

        $data = $request->validate([
            'display_mode' => ['required', Rule::in(array_keys(SuccessEntry::DISPLAY_MODES))],
            'exam' => ['required', Rule::in(array_keys(SuccessEntry::EXAMS))],
            'result' => 'required|string|max:160',
            'merit_position' => 'nullable|integer|min:1|max:200000',
            'year' => ['required', 'integer', Rule::in(SuccessEntry::years())],
            'course_id' => ['nullable', 'integer', Rule::in($courseIds)],
            'batch' => 'nullable|string|max:120',
            'quote' => 'nullable|string|max:600',
            'current_position' => 'nullable|string|max:160',
            'current_institution' => 'nullable|string|max:160',
            'country' => 'nullable|string|max:80',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:min_width=200,min_height=200,max_width=6000,max_height=6000',
            'consent' => 'accepted',
        ]);

        if (SuccessEntry::where('user_id', $user->id)->where('is_active', false)->count() >= 3) {
            return back()->withInput()->with('error', __('You already have results waiting for review. Please wait for the Academy to check them.'));
        }

        $text = fn (?string $v) => $v === null || trim($v) === '' ? null : clean_dashes(trim(strip_tags($v)));

        SuccessEntry::create([
            'user_id' => $user->id,
            'course_id' => $data['course_id'] ?? null,
            'name' => $user->name,
            'display_mode' => $data['display_mode'],
            'photo' => $request->hasFile('photo') ? Uploader::store($request->file('photo'), 'success-entries') : null,
            'batch' => $text($data['batch'] ?? null),
            'exam' => $data['exam'],
            'result' => $text($data['result']),
            'merit_position' => $data['merit_position'] ?? null,
            'year' => $data['year'],
            'quote' => $text($data['quote'] ?? null),
            'current_position' => $text($data['current_position'] ?? null),
            'current_institution' => $text($data['current_institution'] ?? null),
            'country' => $text($data['country'] ?? null),
            'consent_at' => now(),
            'is_active' => false,
        ]);

        return redirect()->route('stories.success')->with('success', __('Thank you. Your result will appear after the Academy checks it.'));
    }

    public function videoForm(Request $request)
    {
        abort_if($request->user()->isStaff(), 403, __('Use a student account to share a video review.'));

        return view('site.stories.video', ['courses' => $this->studentCourses($request)]);
    }

    public function storeVideo(Request $request)
    {
        $user = $request->user();
        abort_if($user->isStaff(), 403);
        $courses = $this->studentCourses($request);
        abort_if($courses->isEmpty(), 403, __('Only enrolled students can share a video review.'));

        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::in($courses->pluck('id')->all())],
            'exam' => ['nullable', Rule::in(array_keys(SuccessEntry::EXAMS))],
            'batch' => 'nullable|string|max:120',
            'video' => 'nullable|required_without:video_url|file|mimetypes:video/mp4,video/webm,video/quicktime|max:61440',
            'video_url' => ['nullable', 'required_without:video', 'url', 'max:255', 'regex:~^https://(www\.|m\.|web\.)?(youtube\.com|youtu\.be|facebook\.com|fb\.watch)/~i'],
            'poster' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'quote' => 'nullable|string|max:300',
            'consent' => 'accepted',
        ], [
            'video.max' => __('The video must be 60 MB or smaller.'),
            'video_url.regex' => __('Paste a YouTube or Facebook video link.'),
        ]);

        if (VideoReview::where('user_id', $user->id)->where('is_approved', false)->count() >= 2) {
            return back()->withInput()->with('error', __('Your earlier video is still waiting for review.'));
        }

        VideoReview::create([
            'user_id' => $user->id,
            'course_id' => $data['course_id'],
            'name' => $user->name,
            'batch' => isset($data['batch']) ? clean_dashes(strip_tags($data['batch'])) : null,
            'exam' => $data['exam'] ?? null,
            'video_path' => $request->hasFile('video') ? $this->storeVideoFile($request->file('video')) : null,
            'video_url' => $request->hasFile('video') ? null : $data['video_url'],
            'poster' => $request->hasFile('poster') ? Uploader::store($request->file('poster'), 'video-reviews') : null,
            'quote' => isset($data['quote']) ? clean_dashes(strip_tags($data['quote'])) : null,
            'is_approved' => false,
        ]);

        return redirect()->route('stories.index')->with('success', __('Thank you. Your video will appear after the Academy reviews it.'));
    }

    /** Approved clips are public, so they live under public/uploads with an unguessable name. */
    private function storeVideoFile(UploadedFile $file): string
    {
        $ext = match ($file->getMimeType()) {
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            default => 'mp4',
        };
        $dir = 'uploads/video-reviews/'.now()->format('Y/m');
        File::ensureDirectoryExists(public_path($dir));
        $name = Str::lower(Str::random(32)).'.'.$ext;
        $file->move(public_path($dir), $name);

        return $dir.'/'.$name;
    }

    private function studentCourses(Request $request)
    {
        return Course::whereIn('id', $request->user()->enrollments()->whereIn('status', self::ENROLLED)->pluck('course_id'))
            ->orderBy('title')->get(['id', 'title']);
    }

    /** Courses that actually have stories, so the filter never offers an empty choice. */
    private function filterCourses()
    {
        return cache()->remember('stories.filter_courses', 600, function () {
            $ids = CourseReview::where('is_approved', true)->distinct()->pluck('course_id')
                ->merge(VideoReview::approved()->whereNotNull('course_id')->distinct()->pluck('course_id'))
                ->merge(SuccessEntry::active()->whereNotNull('course_id')->distinct()->pluck('course_id'))
                ->unique()->values();

            return Course::whereIn('id', $ids)->orderBy('title')->pluck('title', 'id')->all();
        });
    }

    private function alumniUrl(): ?string
    {
        foreach (['alumni.index', 'community.alumni'] as $name) {
            if (Route::has($name)) {
                return route($name);
            }
        }

        return null;
    }

    private function rateChart(array $years): array
    {
        $plotW = self::W - self::PAD_L - self::PAD_R;
        $plotH = self::H - self::PAD_T - self::PAD_B;
        $slot = $plotW / count($years);
        $barW = min(44, $slot * 0.56);
        $base = self::PAD_T + $plotH;

        $bars = [];
        foreach ($years as $i => $y) {
            $h = $plotH * $y['rate'] / 100;
            $x = self::PAD_L + $slot * $i + ($slot - $barW) / 2;
            $bars[] = ['x' => $x, 'w' => $barW, 'cx' => $x + $barW / 2, 'top' => $base - $h, 'path' => $this->barPath($x, $base, $barW, $h)] + $y;
        }
        $grid = array_map(fn ($v) => ['v' => $v, 'y' => $base - $plotH * $v / 100], [0, 25, 50, 75, 100]);

        return ['w' => self::W, 'h' => self::H, 'left' => self::PAD_L, 'right' => self::W - self::PAD_R, 'base' => $base, 'bars' => $bars, 'grid' => $grid];
    }

    private function countChart(array $years): array
    {
        $plotW = self::W - self::PAD_L - self::PAD_R;
        $plotH = self::H - self::PAD_T - self::PAD_B;
        $max = $this->niceMax(max(array_column($years, 'appeared')) ?: 1);
        $slot = $plotW / count($years);
        $barW = min(26, $slot * 0.3);
        $base = self::PAD_T + $plotH;

        $groups = [];
        foreach ($years as $i => $y) {
            $x0 = self::PAD_L + $slot * $i + $slot / 2 - $barW - 1;
            $ha = $plotH * $y['appeared'] / $max;
            $hp = $plotH * $y['passed'] / $max;
            $groups[] = [
                'cx' => self::PAD_L + $slot * $i + $slot / 2,
                'appeared' => $this->barPath($x0, $base, $barW, $ha),
                'passed' => $this->barPath($x0 + $barW + 2, $base, $barW, $hp),
                'passed_cx' => $x0 + $barW + 2 + $barW / 2,
                'passed_top' => $base - $hp,
                'slot_x' => self::PAD_L + $slot * $i,
                'slot_w' => $slot,
            ] + $y;
        }
        $grid = array_map(fn ($f) => ['v' => (int) round($max * $f), 'y' => $base - $plotH * $f], [0, .25, .5, .75, 1]);

        return ['w' => self::W, 'h' => self::H, 'left' => self::PAD_L, 'right' => self::W - self::PAD_R, 'top' => self::PAD_T, 'base' => $base, 'groups' => $groups, 'grid' => $grid];
    }

    /** Bar with 4px rounded top corners, square at the baseline. */
    private function barPath(float $x, float $base, float $w, float $h): string
    {
        if ($h <= 0) {
            return '';
        }
        $r = min(4, $w / 2, $h);
        $top = $base - $h;
        $f = fn ($n) => round($n, 2);

        return 'M'.$f($x).' '.$f($base).'V'.$f($top + $r).'Q'.$f($x).' '.$f($top).' '.$f($x + $r).' '.$f($top)
            .'H'.$f($x + $w - $r).'Q'.$f($x + $w).' '.$f($top).' '.$f($x + $w).' '.$f($top + $r).'V'.$f($base).'Z';
    }

    private function niceMax(int $v): int
    {
        $pow = 10 ** max(0, (int) floor(log10($v)));
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($v <= $m * $pow) {
                return (int) ($m * $pow);
            }
        }

        return 10 * $pow;
    }
}
