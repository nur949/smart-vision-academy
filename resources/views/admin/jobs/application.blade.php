@extends('layouts.admin')
@section('title', $application->reference)
@section('pretitle', 'Own vacancy applicant')
@section('actions')
    <a href="{{ route('admin.job-applications.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All applicants</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ $application->full_name }}</h3></div>
            <div class="card-body">
                <dl class="row mb-0">
                    <dt class="col-sm-4">Vacancy</dt><dd class="col-sm-8">{{ $application->job?->title }}</dd>
                    <dt class="col-sm-4">Phone</dt><dd class="col-sm-8">{{ phone_display($application->phone) }}</dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8">{{ $application->email ?: '-' }}</dd>
                    <dt class="col-sm-4">Qualification</dt><dd class="col-sm-8">{{ $application->qualification ?: '-' }}</dd>
                    <dt class="col-sm-4">Experience</dt><dd class="col-sm-8">{{ $application->experience_years !== null ? $application->experience_years.' years' : '-' }}</dd>
                    <dt class="col-sm-4">Current position</dt><dd class="col-sm-8">{{ $application->current_position ?: '-' }}</dd>
                    <dt class="col-sm-4">Submitted</dt><dd class="col-sm-8">{{ dhaka_time($application->submitted_at) }}</dd>
                </dl>
                @if ($application->cover_note)<hr><h4>Why they are a good fit</h4><p style="white-space:pre-line">{{ $application->cover_note }}</p>@endif
            </div>
            <div class="card-footer">
                @if ($application->cv_path)
                    <a href="{{ route('admin.job-applications.cv', $application) }}" class="btn btn-primary">{!! icon('download') !!} Download CV</a>
                    <span class="text-secondary small ms-2">Downloads are recorded in the activity log.</span>
                @elseif ($application->cv_deleted_at)
                    <span class="text-secondary">CV deleted on {{ dhaka_time($application->cv_deleted_at) }} under the retention setting.</span>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.job-applications.update', $application) }}" class="card mb-3">
            @csrf @method('PUT')
            <div class="card-header"><h3 class="card-title">Review</h3></div>
            <div class="card-body">
                <label class="form-label">Status</label>
                <select name="status" class="form-select mb-3">
                    @foreach (\App\Models\JobApplication::STATUSES as $k => $l)@continue($k === 'draft')<option value="{{ $k }}" @selected($application->status === $k)>{{ $l }}</option>@endforeach
                </select>
                <label class="form-label">Private note</label>
                <textarea name="review_note" class="form-control" rows="4">{{ $application->review_note }}</textarea>
                <div class="form-hint">Shortlisted, Not shortlisted and Appointed notify the applicant.</div>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100">Save</button></div>
        </form>
        <div class="card">
            <div class="card-header"><h3 class="card-title">History</h3></div>
            <ul class="list-group list-group-flush">
                @forelse (array_reverse($application->history ?? []) as $h)
                    <li class="list-group-item small">{{ \App\Models\JobApplication::STATUSES[$h['from']] ?? $h['from'] }} to <b>{{ \App\Models\JobApplication::STATUSES[$h['to']] ?? $h['to'] }}</b><br><span class="text-secondary">{{ $h['by'] }} · {{ dhaka_time($h['at']) }}</span></li>
                @empty
                    <li class="list-group-item small text-secondary">No changes yet.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
