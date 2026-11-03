@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', $employer->company_name)
@section('description', \Illuminate\Support\Str::limit($employer->about ?: __(':name is hiring on Smart Vision Academy.', ['name' => $employer->company_name]), 160))

@php
    $ld = array_filter(['@'.'context' => 'https://schema.org', '@type' => 'Organization', 'name' => $employer->company_name, 'url' => $employer->website ?: $employer->url(), 'logo' => $employer->logo ? media($employer->logo) : null, 'address' => $employer->address]);
@endphp
@push('head')<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>@endpush

@section('content')
@include('site.jobs._nav')
<section class="jb-hero">
    <div class="container ep-hero">
        <span class="ep-logo ep-logo-lg">@if ($employer->logo)<img src="{{ media($employer->logo) }}" alt="" width="88" height="88">@else{{ initials($employer->company_name) }}@endif</span>
        <div>
            <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('jobs.index') }}">{{ __('Jobs & Recruitment') }}</a> {!! icon('chevron-right') !!} <a href="{{ route('employers.index') }}">{{ __('Employers') }}</a></nav>
            <h1>{{ $employer->company_name }}</h1>
            <ul class="jb-meta jb-hero-meta">
                <li>{!! icon('shield-check') !!} {{ __('Verified by Smart Vision Academy') }}</li>
                <li>{!! icon('building') !!} {{ $employer->typeLabel() }}</li>
                @if ($employer->district || $employer->country)<li>{!! icon('map-pin') !!} {{ collect([$employer->district, $employer->country])->filter()->implode(', ') }}</li>@endif
                @if ($employer->website)<li>{!! icon('globe') !!} <a href="{{ $employer->website }}" target="_blank" rel="noopener noreferrer nofollow">{{ parse_url($employer->website, PHP_URL_HOST) }}</a></li>@endif
            </ul>
        </div>
    </div>
</section>

<section class="page-body">
    <div class="container">
        @if ($employer->about)<div class="jb-block"><h2>{{ __('About') }}</h2><p class="jb-pre">{{ $employer->about }}</p></div>@endif
        <h2 class="jb-h2">{{ __('Open jobs') }}</h2>
        @forelse ($jobs as $job)
            @include('site.jobs._card', ['job' => $job, 'savedIds' => []])
        @empty
            <div class="empty">{!! icon('briefcase') !!}<h3>{{ __('No open jobs right now') }}</h3><p>{{ __('Save a job from the list to get reminded before it closes.') }} <a href="{{ route('jobs.index') }}">{{ __('All jobs') }}</a></p></div>
        @endforelse
        @if ($closed->isNotEmpty())
            <h2 class="jb-h2">{{ __('Recently closed') }}</h2>
            @foreach ($closed as $job)@include('site.jobs._card', ['job' => $job, 'savedIds' => []])@endforeach
        @endif
    </div>
</section>
@endsection
