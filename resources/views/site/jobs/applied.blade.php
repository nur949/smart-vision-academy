@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Application received'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.jobs._nav')
<section class="page-body">
    <div class="container container-sm">
        <div class="jb-ack">
            @if ($application->isSubmitted())
                {!! icon('check-circle') !!}
                <h1>{{ __('Application received') }}</h1>
                <p>{{ $job->employer_id ? __('Your application for :job has been sent to :org.', ['job' => $job->label(), 'org' => $job->organisation]) : __('Your application for :job is with the Academy recruitment team.', ['job' => $job->label()]) }}</p>
                <p class="jb-ref">{{ __('Reference') }} <b>{{ $application->reference }}</b></p>
                <dl class="jb-facts">
                    <div><dt>{{ __('Submitted') }}</dt><dd>{{ local_date($application->submitted_at, 'd M Y, h:i A') }}</dd></div>
                    <div><dt>{{ __('Status') }}</dt><dd>{{ $application->statusLabel() }}</dd></div>
                </dl>
                <p class="jb-muted small">{{ __('Keep the reference. To correct something, contact us and mention it.') }}</p>
                <div class="jb-factions jb-factions-row">
                    <a href="{{ route('jobs.tracker') }}" class="btn btn-primary">{{ __('My Applications') }}</a>
                    <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('Contact the Academy') }}</a>
                </div>
            @else
                <h1>{{ __('Your application is a draft') }}</h1>
                <a href="{{ route('jobs.apply', $job->slug) }}" class="btn btn-primary">{{ __('Finish and submit') }}</a>
            @endif
        </div>
    </div>
</section>
@endsection
