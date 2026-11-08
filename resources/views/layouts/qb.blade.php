@extends('layouts.site')

{{-- Question Bank and practice pages: the website header, drawer and footer, with the learner sidebar beside the page.
     The views fill `dash`, as they did in layouts.student. The wrapper carries .stu-body so their panel styles still apply. --}}

@push('robots')<meta name="robots" content="@yield('robots', 'noindex, nofollow')">@endpush

@prepend('head')
<link rel="stylesheet" href="{{ asset('assets/site/student.css') }}?v={{ filemtime(public_path('assets/site/student.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/site/lms.css') }}?v={{ filemtime(public_path('assets/site/lms.css')) }}">
<link rel="stylesheet" data-night href="{{ asset('assets/site/ph-student.css') }}?v={{ filemtime(public_path('assets/site/ph-student.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/site/qb-shell.css') }}?v={{ filemtime(public_path('assets/site/qb-shell.css')) }}">
@endprepend

@section('content')
@php
    $signedIn = auth()->check();
    $qbStrip = array_filter([
        ['qb.hub', ['qb.hub', 'qb.paper', 'qb.paper.*', 'qb.institution*', 'qb.post*', 'qb.subject*', 'qb.models', 'qb.papers'], __('Question Bank'), false],
        ['qb.fast', ['qb.fast*', 'practice.*'], __('Practice'), false],
        ['jobprep.index', ['jobprep.*'], __('Job Assistant'), false],
        ['qb.gk', ['qb.gk'], __('GK & Affairs'), false],
        ['challenge.index', ['challenge.*'], __('Challenge'), true],
        ['qb.mistakes', ['qb.mistakes'], __('Mistake Vault'), true],
        ['qb.bookmarks', ['qb.bookmarks'], __('Bookmarks'), true],
        ['qb.progress', ['qb.progress'], __('Subject Progress'), true],
    ], fn ($l) => Route::has($l[0]) && ($signedIn || ! $l[3]) && ($l[0] !== 'challenge.index' || Route::has('challenge.index') && (string) setting('challenge_enabled', '1') === '1'));
@endphp
<div class="qbl stu-body {{ is_bn() ? 'lang-bn' : 'lang-en' }}">
    <nav class="qbl-strip" aria-label="{{ __('Question Bank') }}">
        @foreach ($qbStrip as [$route, $match, $label])
            <a href="{{ route($route) }}" class="{{ request()->routeIs(...$match) ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <div class="qbl-grid">
        <aside class="qbl-side" aria-label="{{ __('My account') }}">
            @include('site.partials.panel-nav')
        </aside>
        <div class="qbl-main">
            @yield('dash')
        </div>
    </div>
</div>
@endsection
