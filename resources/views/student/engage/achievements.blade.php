@extends('layouts.student')
@section('title', __('My achievements'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush

@php
    $earnedCount = $badges->filter(fn ($b) => $b['earned'])->count();
@endphp

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ __(':e of :t badges earned', ['e' => num($earnedCount), 't' => num($badges->count())]) }}</small>
        <h1>{{ __('My achievements') }}</h1>
    </div>
    <div class="ld-head-actions">
        <a href="{{ route('engage.leaderboard') }}" class="tbtn tbtn-ghostdark">{!! icon('trophy') !!} {{ __('Weekly leaderboard') }}</a>
    </div>
</div>

<div class="lc-stats">
    <div><small>{{ __('Current streak') }}</small><strong>{{ num($streak['current']) }} <em>{{ __('days') }}</em></strong></div>
    <div><small>{{ __('Longest streak') }}</small><strong>{{ num($streak['longest']) }} <em>{{ __('days') }}</em></strong></div>
    <div><small>{{ __('Badges') }}</small><strong>{{ num($earnedCount) }} <em>/ {{ num($badges->count()) }}</em></strong></div>
    <div><small>{{ __('Certificates') }}</small><strong>{{ num($certificates->count()) }}</strong></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Course progress and certificates') }}</h2></div>
    @forelse ($enrollments as $e)
        @php $p = $e->progress(); $cert = $certificates->get($e->id); @endphp
        <div class="eg-cert-row">
            <div>
                <strong>{{ $e->course?->title }}</strong>
                <div class="eg-bar" style="max-width:420px"><span style="width:{{ $p }}%"></span></div>
                <small class="eg-muted">{{ __(':p% complete', ['p' => num($p)]) }}@if ($cert) · {{ __('Certificate no. :no', ['no' => $cert->number]) }}@endif</small>
            </div>
            @if ($cert)
                <a href="{{ route('student.course-certificate', $cert) }}" class="tbtn tbtn-sm tbtn-green">{!! icon('printer') !!} {{ __('Certificate') }}</a>
            @elseif ($p >= 100 && (float) setting('engage_cert_min_avg', 0) > 0)
                <small class="eg-muted">{{ __('Certificate needs an exam average of :p%.', ['p' => num((float) setting('engage_cert_min_avg', 0))]) }}</small>
            @elseif ($e->grantsAccess())
                <a href="{{ route('student.courses.show', $e) }}" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Continue') }}</a>
            @endif
        </div>
    @empty
        <p class="lc-empty">{{ __('Join a course to track your progress and earn a completion certificate.') }} <a href="{{ route('courses.index') }}">{{ __('Browse courses') }}</a></p>
    @endforelse
</section>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Badges') }}</h2><small class="eg-muted">{{ __('Earned badges are highlighted.') }}</small></div>
    <div class="eg-badges">
        @foreach ($badges as $b)
            @php
                $badge = $b['badge'];
                $value = (int) ($b['value'] ?? 0);
                $line = match ($badge->rule) {
                    'course_progress' => __(':p% complete', ['p' => num(min($value, 100))]),
                    'tests_passed' => __('Model Test :n passed', ['n' => num($value)]),
                    'streak_days' => __('Longest streak :n days', ['n' => num($value)]),
                    'leaderboard_top' => $b['value'] ? __('Best weekly rank #:n', ['n' => num($value)]) : __('Not ranked in a finished week yet'),
                    default => __(':v of :t', ['v' => num(min($value, $badge->threshold)), 't' => num($badge->threshold)]),
                };
            @endphp
            <div class="eg-badge {{ $b['earned'] ? 'earned' : '' }}">
                <span class="eg-badge-ic" aria-hidden="true">{!! icon($badge->icon ?: 'award') !!}</span>
                <div>
                    <strong>{{ $badge->label() }}</strong>
                    @if ($badge->description)<small>{{ __($badge->description) }}</small>@endif
                    <div class="eg-bar" role="progressbar" aria-valuenow="{{ $b['pct'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="{{ $badge->label() }}"><span style="width:{{ $b['pct'] }}%"></span></div>
                    <small>@if ($b['earned']){{ __('Earned :d', ['d' => local_date($b['earned']->earned_at, 'd M Y')]) }}@else{{ $line }}@endif</small>
                </div>
            </div>
        @endforeach
    </div>
</section>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Study streak') }}</h2><a href="{{ route('student.streak') }}" class="ld-link">{{ __('Full history') }} {!! icon('arrow-right') !!}</a></div>
        <p class="lc-empty">{{ __('A day counts when you complete a lesson, submit an exam, answer question bank MCQs or today\'s question.') }}</p>
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('My notes') }}</h2><a href="{{ route('student.notes') }}" class="ld-link">{{ __('Open') }} {!! icon('arrow-right') !!}</a></div>
        <p class="lc-empty">{{ __('Notes and bookmarks you add on lesson videos, grouped by course.') }}</p>
    </section>
</div>
@endsection
