<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Employer;
use App\Models\EmployerOrder;
use App\Models\EmployerPackage;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Notifications\StudentNotice;
use App\Support\Notifier;
use App\Support\Uploader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Employer portal: hospitals, NGOs and agencies register, get verified, post jobs
 * (free, or from bought credits when paid posting is on) and review applicants
 * who applied on this site.
 */
class EmployerController extends Controller
{
    /* ---------- Public ---------- */

    public function index()
    {
        $employers = Employer::where('status', 'approved')
            ->withCount(['jobs as open_jobs_count' => fn ($q) => $q->open()])
            ->orderByDesc('open_jobs_count')->orderBy('company_name')->paginate(24);

        return view('site.employers.index', compact('employers'));
    }

    public function show(string $slug)
    {
        $employer = Employer::where('slug', $slug)->where('status', 'approved')->firstOrFail();
        $jobs = $employer->jobs()->open()->orderBy('deadline_date')->get();
        $closed = $employer->jobs()->where('status', 'published')->whereNotIn('id', $jobs->pluck('id'))->latest('deadline_date')->limit(6)->get();

        return view('site.employers.show', compact('employer', 'jobs', 'closed'));
    }

    /* ---------- Registration ---------- */

    public function registerForm(Request $request)
    {
        if ($request->user()?->isEmployer() && $request->user()->employerProfile) {
            return redirect()->route('employer.dashboard');
        }
        abort_unless((string) setting('employer_registration_open', '1') === '1', 404);

        return view('site.employer.register');
    }

    public function register(Request $request)
    {
        abort_unless((string) setting('employer_registration_open', '1') === '1', 404);
        abort_if($request->user() && ! $request->user()->isEmployer(), 403, __('Log out first, then register the employer account with the company contact.'));

        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'type' => ['required', Rule::in(array_keys(Employer::TYPES))],
            'district' => 'nullable|string|max:80',
            'country' => 'required|string|max:80',
            'address' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'registration_no' => 'nullable|string|max:100',
            'document' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
            'contact_name' => 'required|string|max:120',
            'contact_designation' => 'nullable|string|max:120',
            'contact_phone' => ['required', 'string', 'max:20', function ($a, $v, $fail) {
                $phone = bd_phone($v);
                if (! $phone) {
                    $fail(__('Enter a valid Bangladeshi mobile number.'));
                } elseif (User::where('phone', $phone)->exists()) {
                    $fail(__('This mobile number already has an account. Use another number for the employer account.'));
                }
            }],
            'contact_email' => 'required|email|max:150|unique:users,email',
            'password' => ['required', 'confirmed', Password::defaults()],
            'terms' => 'accepted',
        ]);

        $employer = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => clean_dashes($data['contact_name']), 'phone' => bd_phone($data['contact_phone']), 'email' => $data['contact_email'],
                'password' => Hash::make($data['password']), 'role' => 'employer', 'status' => 'active',
            ]);

            return Employer::create([
                'user_id' => $user->id,
                'company_name' => clean_dashes($data['company_name']),
                'slug' => $this->uniqueSlug($data['company_name']),
                'type' => $data['type'], 'district' => $data['district'] ?? null, 'country' => $data['country'],
                'address' => $data['address'] ?? null, 'website' => $data['website'] ?? null, 'registration_no' => $data['registration_no'] ?? null,
                'document' => $request->hasFile('document') ? Uploader::store($request->file('document'), 'employer-docs', true) : null,
                'contact_name' => clean_dashes($data['contact_name']), 'contact_designation' => $data['contact_designation'] ?? null,
                'contact_phone' => bd_phone($data['contact_phone']), 'contact_email' => $data['contact_email'],
                'status' => (string) setting('employer_auto_approve', '0') === '1' ? 'approved' : 'pending',
                'verified_at' => (string) setting('employer_auto_approve', '0') === '1' ? now() : null,
            ]);
        });

        Notifier::person(setting('email_admin'), 'New employer registration: '.$employer->company_name,
            "{$employer->company_name} ({$employer->typeLabel()}) registered on the jobs portal and is waiting for verification.\nContact: {$employer->contact_name}, {$employer->contact_phone}, {$employer->contact_email}");

        Auth::login($employer->user);
        $request->session()->regenerate();

        return redirect()->route('employer.dashboard')->with('success', __('Your employer account is created. You can prepare jobs now; they go live after the Academy verifies your organisation.'));
    }

    /* ---------- Portal ---------- */

    public function dashboard(Request $request)
    {
        $employer = $this->employer($request);
        $jobs = $employer->jobs()->withCount(['applications as applicants_count' => fn ($q) => $q->where('status', '!=', 'draft')])->latest()->limit(8)->get();
        $stats = [
            'live' => $employer->jobs()->open()->count(),
            'pending' => $employer->jobs()->where('status', 'pending')->count(),
            'applicants' => JobApplication::whereIn('job_post_id', $employer->jobs()->select('id'))->where('status', '!=', 'draft')->count(),
            'new' => JobApplication::whereIn('job_post_id', $employer->jobs()->select('id'))->where('status', 'submitted')->count(),
        ];

        return view('site.employer.dashboard', compact('employer', 'jobs', 'stats'));
    }

    public function profile(Request $request)
    {
        return view('site.employer.profile', ['employer' => $this->employer($request)]);
    }

    public function updateProfile(Request $request)
    {
        $employer = $this->employer($request);
        $data = $request->validate([
            'company_name' => 'required|string|max:150',
            'type' => ['required', Rule::in(array_keys(Employer::TYPES))],
            'about' => 'nullable|string|max:3000',
            'district' => 'nullable|string|max:80',
            'country' => 'required|string|max:80',
            'address' => 'nullable|string|max:255',
            'website' => 'nullable|url|max:255',
            'registration_no' => 'nullable|string|max:100',
            'contact_name' => 'required|string|max:120',
            'contact_designation' => 'nullable|string|max:120',
            'contact_email' => 'nullable|email|max:150',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=100,min_height=100',
            'document' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
        ]);
        foreach (['company_name', 'about', 'contact_name'] as $k) {
            $data[$k] = clean_dashes($data[$k] ?? null);
        }
        if ($request->hasFile('logo')) {
            Uploader::delete($employer->logo);
            $data['logo'] = Uploader::store($request->file('logo'), 'employers');
        }
        if ($request->hasFile('document')) {
            Uploader::delete($employer->document);
            $data['document'] = Uploader::store($request->file('document'), 'employer-docs', true);
        }
        // A verified name change goes back for a quick check, so nobody can rename into another organisation.
        if ($employer->isApproved() && $data['company_name'] !== $employer->company_name) {
            $data['status'] = 'pending';
        }
        $employer->update($data);

        return back()->with('success', __('Company profile saved.'));
    }

    public function jobs(Request $request)
    {
        $employer = $this->employer($request);
        $status = $request->get('status');
        $jobs = $employer->jobs()->when(isset(JobPost::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->withCount(['applications as applicants_count' => fn ($q) => $q->where('status', '!=', 'draft')])
            ->latest()->paginate(20)->withQueryString();

        return view('site.employer.jobs', compact('employer', 'jobs', 'status'));
    }

    public function createJob(Request $request)
    {
        $employer = $this->employer($request);
        $job = new JobPost(['country' => $employer->country ?: 'Bangladesh', 'location' => $employer->district, 'category' => 'ngo_private', 'employment_type' => 'full_time', 'apply_method' => 'own', 'deadline_timezone' => 'Asia/Dhaka']);
        if ($from = $request->integer('copy')) {
            $source = $employer->jobs()->findOrFail($from);
            $job = $source->replicate(['slug', 'status', 'credit_used', 'review_note', 'published_on', 'last_checked_on', 'deadline_date', 'deadline_extended_from', 'is_featured']);
        }

        return view('site.employer.job-form', compact('employer', 'job'));
    }

    public function storeJob(Request $request)
    {
        $employer = $this->employer($request);
        $job = new JobPost(['employer_id' => $employer->id, 'status' => 'draft', 'created_by' => $request->user()->id]);

        return $this->saveJob($request, $employer, $job);
    }

    public function editJob(Request $request, JobPost $job)
    {
        $employer = $this->employer($request);
        abort_unless($job->employer_id === $employer->id, 404);

        return view('site.employer.job-form', compact('employer', 'job'));
    }

    public function updateJob(Request $request, JobPost $job)
    {
        $employer = $this->employer($request);
        abort_unless($job->employer_id === $employer->id, 404);

        return $this->saveJob($request, $employer, $job);
    }

    public function closeJob(Request $request, JobPost $job)
    {
        $employer = $this->employer($request);
        abort_unless($job->employer_id === $employer->id, 404);
        $job->update(['status' => $job->status === 'published' ? 'archived' : 'draft']);

        return back()->with('success', __('The job is closed. It stays readable for people who saved it.'));
    }

    public function applicants(Request $request, JobPost $job)
    {
        $employer = $this->employer($request);
        abort_unless($job->employer_id === $employer->id, 404);
        $status = $request->get('status');
        $applications = $job->applications()->where('status', '!=', 'draft')
            ->when(isset(JobApplication::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->latest('submitted_at')->paginate(30)->withQueryString();

        return view('site.employer.applicants', compact('employer', 'job', 'applications', 'status'));
    }

    public function updateApplicant(Request $request, JobApplication $application)
    {
        $employer = $this->employer($request);
        abort_unless($application->job?->employer_id === $employer->id && $application->status !== 'draft', 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(['reviewing', 'shortlisted', 'not_shortlisted', 'appointed'])],
            'review_note' => 'nullable|string|max:2000',
        ]);
        $changed = $application->status !== $data['status'];
        $application->fill($data + ['reviewed_by' => $request->user()->id])->save();
        if ($changed && $data['status'] !== 'reviewing' && $application->user) {
            $application->user->notify(new StudentNotice(
                __('Update on your application'),
                __('Your application :ref for :job is now: :status.', ['ref' => $application->reference, 'job' => $application->job->title, 'status' => $application->statusLabel()]),
                route('jobs.tracker'), 'info'
            ));
        }

        return back()->with('success', __('Applicant updated.'));
    }

    public function applicantCv(Request $request, JobApplication $application)
    {
        $employer = $this->employer($request);
        abort_unless($application->job?->employer_id === $employer->id && $application->status !== 'draft', 404);
        abort_unless($application->cv_path && Storage::disk('local')->exists($application->cv_path), 404);

        return Storage::disk('local')->download($application->cv_path, ($application->reference ?: 'cv').'-'.($application->cv_name ?: 'cv'));
    }

    public function packages(Request $request)
    {
        $employer = $this->employer($request);
        $packages = EmployerPackage::active()->ordered()->get();
        $orders = $employer->orders()->latest()->limit(20)->get();
        $methods = PaymentMethod::where('is_active', true)->whereIn('code', ['bkash', 'nagad', 'rocket', 'bank'])->orderBy('sort_order')->get();

        return view('site.employer.packages', compact('employer', 'packages', 'orders', 'methods'));
    }

    public function buy(Request $request)
    {
        $employer = $this->employer($request);
        abort_unless(Employer::paidPosting(), 404);
        $methods = PaymentMethod::where('is_active', true)->whereIn('code', ['bkash', 'nagad', 'rocket', 'bank'])->pluck('code')->all();
        $data = $request->validate([
            'package' => ['required', Rule::exists('employer_packages', 'id')->where('is_active', true)],
            'payment_method' => ['required', Rule::in($methods)],
            'sender_number' => 'required|string|max:20',
            'transaction_id' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('employer_orders', 'transaction_id')->where('payment_method', $request->input('payment_method'))],
        ]);
        abort_if($employer->orders()->where('status', 'pending')->exists(), 422, __('Your last payment is still being checked. Please wait for it first.'));
        $package = EmployerPackage::findOrFail($data['package']);

        $order = EmployerOrder::create([
            'employer_id' => $employer->id, 'employer_package_id' => $package->id, 'package_name' => $package->name,
            'amount' => $package->price, 'post_credits' => $package->post_credits, 'featured_credits' => $package->featured_credits,
            'validity_days' => $package->validity_days, 'payment_method' => $data['payment_method'],
            'sender_number' => preg_replace('/[^\d+]/', '', $data['sender_number']), 'transaction_id' => strtoupper($data['transaction_id']), 'status' => 'pending',
        ]);
        $order->forceFill(['reference' => 'EMP-'.now('Asia/Dhaka')->format('y').'-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)])->save();
        Notifier::person(setting('email_admin'), 'Employer payment to verify: '.$order->reference, "{$employer->company_name} paid ".money($order->amount)." by {$order->payment_method}, transaction {$order->transaction_id}, for {$order->package_name}.");

        return back()->with('success', __('Payment submitted. Job posts are added as soon as we confirm it, usually within a few hours.'));
    }

    /* ---------- Helpers ---------- */

    private function employer(Request $request): Employer
    {
        return $request->user()->employerProfile;
    }

    private function saveJob(Request $request, Employer $employer, JobPost $job)
    {
        $submitting = $request->input('action') === 'submit';
        $paid = Employer::paidPosting();
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'title_bn' => 'nullable|string|max:200',
            'category' => ['required', Rule::in(array_keys(JobPost::CATEGORIES))],
            'employment_type' => ['required', Rule::in(array_keys(JobPost::TYPES))],
            'location' => 'nullable|string|max:120',
            'country' => 'required|string|max:80',
            'vacancies' => 'nullable|integer|min:1|max:10000',
            'qualification' => 'required|string|max:255',
            'qualification_detail' => 'nullable|string|max:3000',
            'experience_years' => 'nullable|numeric|min:0|max:40',
            'experience_text' => 'nullable|string|max:255',
            'responsibilities' => ($submitting ? 'required' : 'nullable').'|string|max:6000',
            'benefits' => 'nullable|string|max:2000',
            'salary_text' => 'nullable|string|max:200',
            'tags' => 'nullable|string|max:300',
            'deadline_date' => ($submitting ? 'required' : 'nullable').'|date|after_or_equal:today',
            'deadline_time' => 'nullable|date_format:H:i',
            'apply_method' => ['required', Rule::in(['own', 'online', 'email', 'postal', 'in_person'])],
            'apply_url' => 'nullable|required_if:apply_method,online|url:http,https|max:500',
            'apply_instructions' => 'nullable|required_if:apply_method,email,postal,in_person|string|max:3000',
            'source_url' => 'nullable|url:http,https|max:500',
            'feature' => 'nullable|boolean',
        ]);

        $job->fill([
            'title' => clean_dashes($data['title']), 'title_bn' => $data['title_bn'] ?? null,
            'organisation' => $employer->company_name, 'category' => $data['category'], 'employment_type' => $data['employment_type'],
            'location' => $data['location'] ?? null, 'country' => $data['country'], 'vacancies' => $data['vacancies'] ?? null,
            'qualification' => clean_dashes($data['qualification']), 'qualification_detail' => clean_dashes($data['qualification_detail'] ?? null),
            'experience_years' => $data['experience_years'] ?? null, 'experience_text' => $data['experience_text'] ?? null,
            // Employers write plain text; it is stored as escaped paragraphs, never as their HTML.
            'responsibilities' => collect(preg_split('/\R{2,}/', trim((string) ($data['responsibilities'] ?? ''))))->filter()->map(fn ($p) => '<p>'.nl2br(e(clean_dashes($p))).'</p>')->implode(''),
            'benefits' => clean_dashes($data['benefits'] ?? null), 'salary_text' => $data['salary_text'] ?? null,
            'tags' => collect(explode(',', (string) ($data['tags'] ?? '')))->map(fn ($t) => trim($t))->filter()->take(10)->values()->all(),
            'deadline_date' => $data['deadline_date'] ?? null, 'deadline_time' => $data['deadline_time'] ?? null, 'deadline_timezone' => 'Asia/Dhaka',
            'apply_method' => $data['apply_method'], 'is_own' => $data['apply_method'] === 'own',
            'apply_url' => $data['apply_method'] === 'online' ? $data['apply_url'] : null,
            'apply_instructions' => $data['apply_method'] !== 'online' && $data['apply_method'] !== 'own' ? clean_dashes($data['apply_instructions'] ?? null) : null,
            'source_name' => $employer->company_name, 'source_url' => $data['source_url'] ?? null,
        ]);
        if (! $job->slug) {
            $job->slug = Str::slug(Str::limit($data['title'], 60, '')).'-'.Str::lower(Str::random(5));
        }

        if (! $submitting) {
            if (in_array($job->status, ['published', 'pending', 'rejected'], true) && $job->isDirty()) {
                $job->status = 'draft';
            }
            $job->save();

            return redirect()->route('employer.jobs.edit', $job)->with('success', __('Saved as a draft. Submit it when it is ready.'));
        }

        if (! $employer->isApproved()) {
            $job->status = 'draft';
            $job->save();

            return redirect()->route('employer.jobs.edit', $job)->with('error', __('Saved as a draft. You can submit jobs once the Academy verifies your organisation.'));
        }

        $needsReview = (string) setting('employer_job_needs_approval', '1') === '1';
        $firstSubmission = ! $job->credit_used && in_array($job->status, ['draft', 'rejected', null], true);

        DB::beginTransaction();
        try {
            if ($firstSubmission && $paid) {
                $locked = Employer::whereKey($employer->id)->lockForUpdate()->first();
                if ($locked->availablePosts() < 1) {
                    DB::rollBack();
                    $job->status = 'draft';
                    $job->save();

                    return redirect()->route('employer.packages')->with('error', __('You have no job posts left. Choose a package to publish this job; it is saved as a draft.'));
                }
                $locked->decrement('post_credits');
                $job->credit_used = true;
                if ($request->boolean('feature') && $locked->availableFeatured() > 0) {
                    $locked->decrement('featured_credits');
                    $job->is_featured = true;
                }
            } elseif ($firstSubmission && ($left = $employer->freePostsLeftThisMonth()) !== null && $left < 1) {
                DB::rollBack();
                $job->status = 'draft';
                $job->save();

                return redirect()->route('employer.jobs.edit', $job)->with('error', __('You have used this month\'s free job posts. The job is saved as a draft; submit it next month or contact the Academy.'));
            }

            $job->status = $needsReview ? 'pending' : 'published';
            if (! $needsReview) {
                $job->published_on = $job->published_on ?? now('Asia/Dhaka')->toDateString();
                $job->last_checked_on = now('Asia/Dhaka')->toDateString();
            }
            $job->review_note = null;
            $job->save();
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($needsReview) {
            Notifier::person(setting('email_admin'), 'Job to approve: '.$job->title, "{$employer->company_name} submitted \"{$job->title}\" for approval.");
        }

        return redirect()->route('employer.jobs')->with('success', $needsReview ? __('Submitted. The job goes live after the Academy checks it, usually within one working day.') : __('Your job is live.'));
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'employer';
        $slug = $base;
        for ($i = 2; Employer::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
