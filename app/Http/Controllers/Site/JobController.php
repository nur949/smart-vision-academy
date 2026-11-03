<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CvResource;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\JobReport;
use App\Models\JobSave;
use App\Notifications\StudentNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Jobs & Recruitment: listings, details, saved jobs with a personal tracker, CV resources and the Academy's own vacancies. */
class JobController extends Controller
{
    public const EXPERIENCE = ['0' => 'No experience needed', '1' => 'Up to 1 year', '2' => 'Up to 2 years', '3' => 'Up to 3 years', '5' => 'Up to 5 years'];

    public const DEADLINES = ['open' => 'Open now', 'week' => 'Closing in 7 days', 'all' => 'Include closed'];

    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => ['nullable', Rule::in(array_keys(JobPost::CATEGORIES))],
            'organisation' => 'nullable|string|max:150',
            'location' => 'nullable|string|max:100',
            'qualification' => 'nullable|string|max:100',
            'experience' => ['nullable', Rule::in(array_keys(self::EXPERIENCE))],
            'deadline' => ['nullable', Rule::in(array_keys(self::DEADLINES))],
            'sort' => 'nullable|in:deadline,newest',
        ]);
        $deadline = $f['deadline'] ?? 'open';
        $like = fn (string $v) => '%'.addcslashes($v, '%_\\').'%';

        $jobs = JobPost::published()->with('employer:id,slug,logo,status')
            ->when($deadline === 'open', fn ($q) => $q->open())
            ->when($deadline === 'week', fn ($q) => $q->open()->whereNotNull('deadline_date')->where('deadline_date', '<=', now('Asia/Dhaka')->addDays(7)->toDateString()))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('category', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('title', 'like', $like($v))->orWhere('title_bn', 'like', $like($v))
                ->orWhere('organisation', 'like', $like($v))->orWhere('qualification', 'like', $like($v))->orWhere('tags', 'like', $like($v))))
            ->when($f['organisation'] ?? null, fn ($q, $v) => $q->where('organisation', $v))
            ->when($f['location'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('location', 'like', $like($v))->orWhere('country', 'like', $like($v))))
            ->when($f['qualification'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('qualification', 'like', $like($v))->orWhere('qualification_detail', 'like', $like($v))))
            ->when(isset($f['experience']), fn ($q) => $q->where(fn ($w) => $w->whereNull('experience_years')->orWhere('experience_years', '<=', (float) $f['experience'])))
            ->when(($f['sort'] ?? 'deadline') === 'newest', fn ($q) => $q->latest('published_on')->latest('id'), fn ($q) => $q->orderByRaw('deadline_date IS NULL')->orderBy('deadline_date')->latest('id'))
            ->paginate(15)->withQueryString();

        $organisations = JobPost::published()->distinct()->orderBy('organisation')->pluck('organisation');
        $counts = JobPost::open()->select('category', DB::raw('COUNT(*) as n'))->groupBy('category')->pluck('n', 'category');
        $savedIds = $request->user() ? JobSave::where('user_id', $request->user()->id)->pluck('job_post_id')->all() : [];

        return view('site.jobs.index', compact('jobs', 'f', 'deadline', 'organisations', 'counts', 'savedIds'));
    }

    public function show(Request $request, string $slug)
    {
        $job = JobPost::where('slug', $slug)->firstOrFail();
        $preview = $job->status !== 'published';
        // Drafts and archived listings are visible to staff only, as a preview.
        abort_if($preview && ! $request->user()?->isStaff() && $job->status === 'draft', 404);

        $save = $request->user() ? JobSave::where('user_id', $request->user()->id)->where('job_post_id', $job->id)->first() : null;
        $myApplication = $job->is_own && $request->user() ? JobApplication::where('job_post_id', $job->id)->where('user_id', $request->user()->id)->first() : null;
        $courses = Course::active()->whereIn('code', $job->related_course_codes ?: [])->get();
        if ($courses->isEmpty()) {
            $courses = Course::active()->whereHas('category', fn ($c) => $c->where('slug', $job->category === 'international' ? 'english-nurses-midwives' : 'job-care'))
                ->orderByDesc('is_featured')->ordered()->limit(3)->get();
        }
        $resources = CvResource::active()->whereIn('group', ['bd_cv', 'intl_cv', 'cover_letter', 'checklist'])->ordered()->limit(4)->get();
        $similar = JobPost::open()->where('id', '!=', $job->id)->where('category', $job->category)->orderBy('deadline_date')->limit(3)->get();

        return view('site.jobs.show', compact('job', 'preview', 'save', 'myApplication', 'courses', 'resources', 'similar'));
    }

    /** The authorised circular file, shown inline; unauthorised uploads are never served. */
    public function attachment(string $slug)
    {
        $job = JobPost::published()->where('slug', $slug)->where('attachment_authorised', true)->whereNotNull('attachment')->firstOrFail();
        abort_unless(Storage::disk('public')->exists($job->attachment) || is_file(public_path($job->attachment)), 404);

        return redirect(media($job->attachment));
    }

    public function report(Request $request, string $slug)
    {
        $job = JobPost::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(JobReport::REASONS))],
            'message' => 'nullable|string|max:1000',
        ]);
        $ipHash = hash('sha256', $request->ip().config('app.key'));
        $recent = JobReport::where('job_post_id', $job->id)->where('ip_hash', $ipHash)->where('created_at', '>', now()->subHour())->exists();
        if (! $recent) {
            JobReport::create(['job_post_id' => $job->id, 'user_id' => $request->user()?->id, 'reason' => $data['reason'], 'message' => clean_dashes($data['message'] ?? null), 'ip_hash' => $ipHash]);
        }

        return back()->with('success', __('Thank you. We will check this listing against the original source.'));
    }

    public function toggleSave(Request $request, string $slug)
    {
        $job = JobPost::whereIn('status', ['published', 'archived'])->where('slug', $slug)->firstOrFail();
        $save = JobSave::where('user_id', $request->user()->id)->where('job_post_id', $job->id)->first();
        if ($save) {
            $save->delete();
            $saved = false;
        } else {
            JobSave::create(['user_id' => $request->user()->id, 'job_post_id' => $job->id]);
            $saved = true;
        }
        $message = $saved ? __('Saved to your jobs.') : __('Removed from your saved jobs.');

        return $request->expectsJson() ? response()->json(['saved' => $saved, 'message' => $message]) : back()->with('success', $message);
    }

    public function saved(Request $request)
    {
        $saves = JobSave::where('user_id', $request->user()->id)->with('job')->latest()->get()->filter(fn ($s) => $s->job)->values();
        $upcoming = $saves->filter(fn ($s) => $s->job->isOpen() && $s->job->daysLeft() !== null && $s->job->daysLeft() <= 7)->sortBy(fn ($s) => $s->job->deadline_date)->values();

        return view('site.jobs.saved', compact('saves', 'upcoming'));
    }

    public function tracker(Request $request)
    {
        $user = $request->user();
        $saves = JobSave::where('user_id', $user->id)->with('job')->orderByRaw("FIELD(status, 'interview', 'applied', 'interested', 'selected', 'not_selected')")->latest('updated_at')->get()->filter(fn ($s) => $s->job)->values();
        $ownApplications = JobApplication::where('user_id', $user->id)->with('job:id,title,title_bn,slug,organisation')->latest()->get();

        return view('site.jobs.tracker', compact('saves', 'ownApplications'));
    }

    public function updateSave(Request $request, JobSave $save)
    {
        abort_unless($save->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(JobSave::STATUSES))],
            'applied_on' => 'nullable|date|before_or_equal:today',
            'interview_on' => 'nullable|date',
            'note' => 'nullable|string|max:2000',
            'remind' => 'nullable|boolean',
        ]);
        $data['note'] = clean_dashes($data['note'] ?? null);
        $data['remind'] = $request->boolean('remind');
        $save->update($data);

        return back()->with('success', __('Your record is updated.'));
    }

    public function resources(Request $request)
    {
        $group = $request->get('group');
        $all = CvResource::active()->ordered()->get();
        $items = isset(CvResource::GROUPS[$group]) ? $all->where('group', $group) : $all;
        $groups = collect(CvResource::GROUPS)->filter(fn ($l, $k) => $all->where('group', $k)->isNotEmpty());

        return view('site.jobs.resources', compact('items', 'groups', 'group'));
    }

    public function resourcePreview(string $slug)
    {
        $resource = CvResource::active()->where('slug', $slug)->whereNotNull('pdf_file')->firstOrFail();

        return view('site.jobs.resource-preview', compact('resource'));
    }

    /* ---------- The Academy's own vacancies ---------- */

    public function applyForm(Request $request, string $slug)
    {
        $job = JobPost::published()->where('is_own', true)->where('slug', $slug)->firstOrFail();
        $user = $request->user();
        $application = JobApplication::firstOrNew(['job_post_id' => $job->id, 'user_id' => $user->id], [
            'full_name' => $user->name, 'phone' => $user->phone, 'email' => $user->email, 'status' => 'draft',
        ]);
        if ($application->isSubmitted()) {
            return redirect()->route('jobs.applied', [$job->slug])->with('status', __('You have already applied for this vacancy.'));
        }
        abort_unless($job->isOpen(), 410, __('This vacancy is closed.'));

        return view('site.jobs.apply', compact('job', 'application'));
    }

    public function applySave(Request $request, string $slug)
    {
        $job = JobPost::published()->where('is_own', true)->where('slug', $slug)->firstOrFail();
        abort_unless($job->isOpen(), 410, __('This vacancy is closed.'));
        $user = $request->user();
        $application = JobApplication::firstOrNew(['job_post_id' => $job->id, 'user_id' => $user->id]);
        if ($application->exists && $application->isSubmitted()) {
            return redirect()->route('jobs.applied', [$job->slug]);
        }
        $submitting = $request->input('action') === 'submit';
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) { if (! bd_phone($v)) { $fail(__('Enter a valid Bangladeshi mobile number.')); } }],
            'email' => 'nullable|email|max:150',
            'qualification' => ($submitting ? 'required' : 'nullable').'|string|max:200',
            'experience_years' => 'nullable|numeric|min:0|max:50',
            'current_position' => 'nullable|string|max:150',
            'cover_note' => 'nullable|string|max:3000',
            'cv' => [($submitting && ! $application->cv_path) ? 'required' : 'nullable', 'file', 'max:5120', 'mimes:pdf,doc,docx', 'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/zip,application/octet-stream'],
            'confirm' => $submitting ? 'accepted' : 'nullable',
        ]);

        $application->fill([
            'full_name' => clean_dashes($data['full_name']), 'phone' => bd_phone($data['phone']), 'email' => $data['email'] ?? null,
            'qualification' => $data['qualification'] ?? null, 'experience_years' => $data['experience_years'] ?? null,
            'current_position' => $data['current_position'] ?? null, 'cover_note' => clean_dashes($data['cover_note'] ?? null),
        ]);
        if ($request->hasFile('cv')) {
            if ($application->cv_path) {
                Storage::disk('local')->delete($application->cv_path);
            }
            $file = $request->file('cv');
            $application->cv_path = $file->storeAs('job-cvs/'.$job->id, \Illuminate\Support\Str::random(40).'.'.$file->guessExtension(), 'local');
            $application->cv_name = mb_substr(preg_replace('/[^\pL\pN ._-]/u', '', $file->getClientOriginalName()), 0, 120);
        }
        $application->status = $application->status ?: 'draft';

        if (! $submitting) {
            $application->save();

            return redirect()->route('jobs.apply', $job->slug)->with('success', __('Draft saved. You can finish it any time before the deadline.'));
        }

        DB::transaction(function () use ($application, $job) {
            $application->status = 'submitted';
            $application->submitted_at = now();
            $application->save();
            $application->reference = 'SVA-JOB-'.now('Asia/Dhaka')->format('y').'-'.str_pad((string) $application->id, 5, '0', STR_PAD_LEFT);
            $application->saveQuietly();
        });
        $user->notify(new StudentNotice(
            __('Application received'),
            __('Your application for :job has reference :ref. We will contact you if you are shortlisted.', ['job' => $job->title, 'ref' => $application->reference]),
            route('jobs.applied', $job->slug), 'success'
        ));

        return redirect()->route('jobs.applied', $job->slug);
    }

    public function applied(Request $request, string $slug)
    {
        $job = JobPost::where('is_own', true)->where('slug', $slug)->firstOrFail();
        $application = JobApplication::where('job_post_id', $job->id)->where('user_id', $request->user()->id)->firstOrFail();

        return view('site.jobs.applied', compact('job', 'application'));
    }

    public function myCv(Request $request, JobApplication $application)
    {
        abort_unless($application->user_id === $request->user()->id && $application->cv_path && Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->download($application->cv_path, $application->cv_name ?: 'cv');
    }
}
