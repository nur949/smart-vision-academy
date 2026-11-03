<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobApplication;
use App\Models\JobPost;
use App\Notifications\StudentNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Applications for the Academy's own vacancies. Only staff with the "recruitment" permission reach these screens. */
class JobApplicationController extends Controller
{
    public function index(Request $request)
    {
        $jobId = $request->integer('job') ?: null;
        $status = $request->get('status');
        // Applications to employers' own jobs belong to those employers; this screen is for the Academy's vacancies.
        $applications = JobApplication::where('status', '!=', 'draft')->whereHas('job', fn ($q) => $q->whereNull('employer_id'))
            ->when($jobId, fn ($q) => $q->where('job_post_id', $jobId))
            ->when(isset(JobApplication::STATUSES[$status]), fn ($q) => $q->where('status', $status))
            ->when(trim((string) $request->get('q')), fn ($q, $v) => $q->where(fn ($w) => $w->where('reference', 'like', "%$v%")->orWhere('full_name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->with('job:id,title')->latest('submitted_at')->paginate(30)->withQueryString();
        $jobs = JobPost::where('is_own', true)->whereNull('employer_id')->orderByDesc('id')->get(['id', 'title']);

        return view('admin.jobs.applications', compact('applications', 'jobs', 'jobId', 'status'));
    }

    public function show(JobApplication $application)
    {
        abort_if($application->status === 'draft' || $application->job?->employer_id, 404);
        $application->load('job', 'user:id,name,phone,email');

        return view('admin.jobs.application', compact('application'));
    }

    public function update(Request $request, JobApplication $application)
    {
        abort_if($application->status === 'draft' || $application->job?->employer_id, 404);
        $data = $request->validate([
            'status' => ['required', Rule::in(array_diff(array_keys(JobApplication::STATUSES), ['draft']))],
            'review_note' => 'nullable|string|max:3000',
        ]);
        $changed = $application->status !== $data['status'];
        $application->fill($data + ['reviewed_by' => $request->user()->id])->save();

        if ($changed && in_array($data['status'], ['shortlisted', 'not_shortlisted', 'appointed'], true) && $application->user) {
            $application->user->notify(new StudentNotice(
                __('Update on your application'),
                __('Your application :ref for :job is now: :status.', ['ref' => $application->reference, 'job' => $application->job->title, 'status' => $application->statusLabel()]),
                route('jobs.tracker'), 'info'
            ));
        }

        return back()->with('success', 'Application updated.');
    }

    public function cv(JobApplication $application)
    {
        abort_if($application->job?->employer_id, 404);
        abort_unless($application->cv_path && Storage::disk('local')->exists($application->cv_path), 404);
        \App\Models\ActivityLog::record('job_application.cv', $application, 'Downloaded the CV for '.$application->reference);

        return Storage::disk('local')->download($application->cv_path, ($application->reference ?: 'cv').'-'.($application->cv_name ?: 'cv'));
    }
}
