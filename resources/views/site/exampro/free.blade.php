@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Free Model Tests'))
@section('description', __('A free full model test every week with a merit list, plus free practice tests for nursing licensing and job exams.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-exampro.js') }}?v={{ filemtime(public_path('assets/site/mod-exampro.js')) }}" defer></script>@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), 'Free Model Tests' => null], 'title' => 'Free Model Tests', 'text' => 'One full model test every week, free for every registered student.'])
<section class="page-body"><div class="container">

@php
    $target = $weekly ? ($weekly->starts_at && $weekly->starts_at->isFuture() ? $weekly->starts_at : $weekly->ends_at) : $nextSlot;
    $running = $weekly && $weekly->isRunning();
@endphp
<div class="ep-weekly">
    <div class="ep-weekly-main">
        <span class="ep-label">{{ __('This week') }}</span>
        @if ($weekly)
            <h2>{{ $weekly->title }}</h2>
            <p class="muted">{{ __(':q questions, :m minutes', ['q' => num($weekly->questions_count), 'm' => num($weekly->duration_minutes)]) }}@if ((float) $weekly->negative_mark > 0), {{ __(':n negative per wrong answer', ['n' => num((float) $weekly->negative_mark)]) }}@endif</p>
            <p class="ep-when">{!! icon('calendar') !!} {{ $weekly->starts_at ? local_date($weekly->starts_at, 'l, d M Y, h:i A') : __('Open now') }}@if ($weekly->ends_at) {{ __('to :t', ['t' => local_date($weekly->ends_at, 'h:i A')]) }}@endif</p>
            <div class="ep-weekly-actions">
                <a href="{{ route('exams.show', $weekly->slug) }}" class="btn btn-primary">{{ $running ? __('Take the test') : __('See details') }}</a>
                @guest<a href="{{ route('register') }}" class="btn btn-outline">{{ __('Create a free account') }}</a>@endguest
            </div>
        @else
            <h2>{{ __('Next weekly test') }}</h2>
            <p class="muted">{{ __('The questions are posted before the test opens. Log in on time; the merit list is published after it closes.') }}</p>
            <p class="ep-when">{!! icon('calendar') !!} {{ local_date($nextSlot, 'l, d M Y, h:i A') }}</p>
        @endif
    </div>
    @if ($target)
        <div class="ep-countdown" x-data="epCountdown" data-target="{{ $target->toIso8601String() }}">
            <small>{{ $running ? __('Closes in') : __('Starts in') }}</small>
            <div class="ep-cd-cells">
                <span><b x-text="days">0</b>{{ __('days') }}</span>
                <span><b x-text="hours">00</b>{{ __('hours') }}</span>
                <span><b x-text="minutes">00</b>{{ __('min') }}</span>
                <span><b x-text="seconds">00</b>{{ __('sec') }}</span>
            </div>
        </div>
    @endif
</div>

<div class="ep-section-head"><h2>{{ __('Past weekly tests') }}</h2></div>
<div class="ep-past">
    @forelse ($past as $x)
        <div class="ep-past-row">
            <div class="ep-past-t">
                <strong>{{ $x->title }}</strong>
                <small>{{ local_date($x->starts_at ?? $x->ends_at, 'd M Y') }} · {{ __(':n candidates', ['n' => num($x->ranked_count)]) }}</small>
            </div>
            <ol class="ep-podium">
                @if ($x->resultsReleased())
                    @foreach ($x->attempts as $a)
                        <li><b>{{ num($a->merit_position) }}</b> {{ $a->candidateName() }} <small>{{ num((float) $a->final_marks) }}/{{ num((float) $a->total_marks) }}</small></li>
                    @endforeach
                @else
                    <li class="muted">{{ __('Result not published yet') }}</li>
                @endif
            </ol>
            @if ($x->resultsReleased())<a href="{{ route('exams.merit', $x->slug) }}" class="btn btn-outline btn-sm">{{ __('Merit list') }}</a>@endif
        </div>
    @empty
        <div class="empty">{!! icon('trophy') !!}<h3>{{ __('The first weekly test is coming up') }}</h3></div>
    @endforelse
</div>
{{ $past->links() }}

@if ($freeTests->isNotEmpty())
    <div class="ep-section-head"><h2>{{ __('Free tests you can take any time') }}</h2></div>
    <div class="test-grid">@foreach ($freeTests as $exam)@include('site.partials.test-card', ['exam' => $exam])@endforeach</div>
@endif

</div></section>
@endsection
