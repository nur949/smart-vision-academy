@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('My jobs'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => route('employer.dashboard'), 'My jobs' => null], 'title' => 'My *jobs*', 'text' => $employer->company_name])
@include('site.employer._nav')

<section class="page-body">
    <div class="container">
        <div class="ep-head">
            <nav class="blog-bar" aria-label="{{ __('Status') }}">
                <a href="{{ route('employer.jobs') }}" class="{{ $status ? '' : 'active' }}">{{ __('All') }}</a>
                @foreach (\App\Models\JobPost::STATUSES as $k => $l)<a href="{{ route('employer.jobs', ['status' => $k]) }}" class="{{ $status === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
            </nav>
            <a href="{{ route('employer.jobs.create') }}" class="btn btn-primary">{!! icon('plus') !!} {{ __('Post a job') }}</a>
        </div>
        @include('site.employer._jobs-table', ['jobs' => $jobs])
        {{ $jobs->links() }}
    </div>
</section>
@endsection
