@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Employer dashboard'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => null], 'title' => $employer->company_name, 'text' => $employer->typeLabel()])
@include('site.employer._nav')

<section class="page-body">
    <div class="container">
        <div class="ep-stats">
            <div><b>{{ num($stats['live']) }}</b><span>{{ __('Live jobs') }}</span></div>
            <div><b>{{ num($stats['pending']) }}</b><span>{{ __('Waiting for approval') }}</span></div>
            <div><b>{{ num($stats['applicants']) }}</b><span>{{ __('Applicants') }}</span></div>
            <div><b>{{ num($stats['new']) }}</b><span>{{ __('New, not reviewed') }}</span></div>
            @if (\App\Models\Employer::paidPosting())
                <div class="ep-credit"><b>{{ num($employer->availablePosts()) }}</b><span>{{ __('Job posts left') }}@if ($employer->credits_expire_on && $employer->availablePosts()) · {{ __('until :d', ['d' => local_date($employer->credits_expire_on)]) }}@endif</span></div>
            @elseif (($left = $employer->freePostsLeftThisMonth()) !== null)
                <div class="ep-credit"><b>{{ num($left) }}</b><span>{{ __('Free posts left this month') }}</span></div>
            @endif
        </div>

        <div class="ep-head">
            <h2 class="jb-h2">{{ __('Recent jobs') }}</h2>
            <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary">{!! icon('plus') !!} {{ __('Post a job') }}</a>
        </div>
        @include('site.employer._jobs-table', ['jobs' => $jobs])

        @if ($employer->isApproved())
            <p class="jb-note">{!! icon('external') !!} <a href="{{ $employer->url() }}">{{ __('See your public company page') }}</a></p>
        @endif
    </div>
</section>
@endsection
