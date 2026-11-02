@extends('layouts.student')
@section('title', __('Study streak'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush

@php $today = \App\Services\Streak::today(); @endphp

@section('dash')
<div class="ld-head">
    <div>
        <a href="{{ route('student.achievements') }}" class="lc-back">{!! icon('arrow-left') !!} {{ __('My achievements') }}</a>
        <h1>{{ __('Study streak') }}</h1>
    </div>
</div>

<div class="lc-stats">
    <div><small>{{ __('Current streak') }}</small><strong>{{ num($stats['current']) }} <em>{{ __('days') }}</em></strong></div>
    <div><small>{{ __('Longest streak') }}</small><strong>{{ num($stats['longest']) }} <em>{{ __('days') }}</em></strong></div>
    <div><small>{{ __('Total study days') }}</small><strong>{{ num($stats['total']) }}</strong></div>
    <div><small>{{ __('Today') }}</small><strong>{{ $stats['active_today'] ? __('Done') : __('Not yet') }}</strong></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Last 12 months') }}</h2><small class="eg-muted">{{ __('A day counts when you complete a lesson, submit an exam, answer question bank MCQs or today\'s question.') }}</small></div>
    <div class="eg-months">
        @foreach ($months as $m)
            @php
                $daysIn = $m->daysInMonth;
                $lead = ($m->dayOfWeek + 1) % 7; // weeks start on Saturday
                $count = 0;
            @endphp
            <div class="eg-month">
                <h3>{{ local_date($m, 'F Y') }}</h3>
                <div class="eg-heat">
                    @for ($b = 0; $b < $lead; $b++)<span class="blank"></span>@endfor
                    @for ($d = 1; $d <= $daysIn; $d++)
                        @php $date = $m->copy()->day($d); $key = $date->toDateString(); $on = isset($days[$key]); $count += $on ? 1 : 0; @endphp
                        <span class="{{ $on ? 'on' : '' }} {{ $key === $today->toDateString() ? 'today' : '' }}" title="{{ local_date($date, 'd M') }}"></span>
                    @endfor
                </div>
                <small class="eg-muted">{{ __(':n study days', ['n' => num($count)]) }}</small>
            </div>
        @endforeach
    </div>
</section>
@endsection
