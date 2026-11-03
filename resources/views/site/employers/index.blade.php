@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Employers hiring nurses and midwives'))
@section('description', __('Verified hospitals, NGOs and agencies posting nursing and health jobs on Smart Vision Academy.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), 'Employers' => null], 'title' => 'Verified *employers*', 'text' => 'Organisations checked by the Academy, with their open jobs.'])
@include('site.jobs._nav')

<section class="page-body">
    <div class="container">
        <div class="ep-grid">
            @forelse ($employers as $e)
                <a href="{{ $e->url() }}" class="ep-card">
                    <span class="ep-logo">@if ($e->logo)<img src="{{ media($e->logo) }}" alt="" width="56" height="56" loading="lazy">@else{{ initials($e->company_name) }}@endif</span>
                    <span class="ep-card-body">
                        <strong>{{ $e->company_name }} <span class="ep-verified" title="{{ __('Verified by Smart Vision Academy') }}">{!! icon('shield-check') !!}</span></strong>
                        <small>{{ $e->typeLabel() }}@if ($e->district) · {{ $e->district }}@endif</small>
                        <em>{{ __(':n open jobs', ['n' => num($e->open_jobs_count)]) }}</em>
                    </span>
                </a>
            @empty
                <div class="empty">{!! icon('building') !!}<h3>{{ __('No employers yet') }}</h3></div>
            @endforelse
        </div>
        {{ $employers->links() }}
        <div class="ep-cta">
            <div><strong>{{ __('Hiring nurses or midwives?') }}</strong><span>{{ \App\Models\Employer::paidPosting() ? __('Register your organisation and post jobs.') : __('Register your organisation and post jobs for free.') }}</span></div>
            <a href="{{ route('employer.register') }}" class="btn btn-primary">{{ __('Post a job') }}</a>
        </div>
    </div>
</section>
@endsection
