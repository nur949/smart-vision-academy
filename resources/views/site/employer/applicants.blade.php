@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Applicants: :t', ['t' => $job->label()]))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => route('employer.dashboard'), 'My jobs' => route('employer.jobs'), 'Applicants' => null], 'title' => $job->label(), 'text' => __('Deadline').': '.($job->deadlineText() ?: __('Not stated'))])
@include('site.employer._nav')

<section class="page-body">
    <div class="container">
        <nav class="blog-bar" aria-label="{{ __('Status') }}">
            <a href="{{ route('employer.jobs.applicants', $job) }}" class="{{ $status ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach (['submitted', 'reviewing', 'shortlisted', 'not_shortlisted', 'appointed'] as $k)<a href="{{ route('employer.jobs.applicants', [$job, 'status' => $k]) }}" class="{{ $status === $k ? 'active' : '' }}">{{ __(\App\Models\JobApplication::STATUSES[$k]) }}</a>@endforeach
        </nav>

        @forelse ($applications as $a)
            <form method="POST" action="{{ route('employer.applicants.update', $a) }}" class="jb-track">
                @csrf @method('PUT')
                <div class="jb-track-head">
                    <div>
                        <h3>{{ $a->full_name }}</h3>
                        <p class="jb-muted small">{{ $a->reference }} · {{ local_date($a->submitted_at, 'd M Y, h:i A') }}</p>
                    </div>
                    <span class="jb-status jb-status-{{ $a->status }}">{{ $a->statusLabel() }}</span>
                </div>
                <dl class="jb-facts">
                    <div><dt>{{ __('Qualification') }}</dt><dd>{{ $a->qualification ?: '-' }}</dd></div>
                    <div><dt>{{ __('Experience') }}</dt><dd>{{ $a->experience_years !== null ? __(':n years', ['n' => num((float) $a->experience_years)]) : '-' }}@if ($a->current_position) · {{ $a->current_position }}@endif</dd></div>
                    <div><dt>{{ __('Contact') }}</dt><dd><a href="{{ phone_href($a->phone) }}">{{ phone_display($a->phone) }}</a>@if ($a->email) · <a href="mailto:{{ $a->email }}">{{ $a->email }}</a>@endif</dd></div>
                    @if ($a->cover_note)<div><dt>{{ __('Why a good fit') }}</dt><dd class="jb-pre">{{ $a->cover_note }}</dd></div>@endif
                </dl>
                <div class="jb-track-grid">
                    <label class="field"><span>{{ __('Status') }}</span>
                        <select name="status" class="select">@foreach (['reviewing', 'shortlisted', 'not_shortlisted', 'appointed'] as $k)<option value="{{ $k }}" @selected($a->status === $k)>{{ __(\App\Models\JobApplication::STATUSES[$k]) }}</option>@endforeach</select>
                    </label>
                    <label class="field jb-track-note"><span>{{ __('Private note (only you see it)') }}</span><textarea name="review_note" class="textarea" rows="2" maxlength="2000">{{ $a->review_note }}</textarea></label>
                </div>
                <div class="jb-track-foot">
                    <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
                    @if ($a->cv_path)<a href="{{ route('employer.applicants.cv', $a) }}" class="btn btn-outline btn-sm">{!! icon('download') !!} {{ __('Download CV') }}</a>@endif
                    <span class="jb-muted small">{{ __('Shortlisted, Not shortlisted and Appointed notify the applicant.') }}</span>
                </div>
            </form>
        @empty
            <div class="empty">{!! icon('users') !!}<h3>{{ __('No applicants yet') }}</h3><p>{{ __('Applications made on this site appear here with the CV.') }}</p></div>
        @endforelse
        {{ $applications->links() }}
        <p class="jb-note">{!! icon('lock') !!} {{ __('Use applicant details only for this recruitment. CVs are deleted after the retention period set by the Academy.') }}</p>
    </div>
</section>
@endsection
