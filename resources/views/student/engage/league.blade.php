@extends('layouts.student')
@section('title', __('My league'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush

@php
    $league = $me['league'];
    $sources = ['mcq' => __('MCQ practice'), 'daily' => __("Today's question"), 'lesson' => __('Lesson completed'), 'exam' => __('Exam')];
    $leagueNames = collect(\App\Services\Xp::LEAGUES)->map(fn ($l) => __($l[0].' League'));
@endphp

@section('dash')
<div class="ld-head">
    <div>
        <a href="{{ route('student.dashboard') }}" class="lc-back">{!! icon('arrow-left') !!} {{ __('Dashboard') }}</a>
        <h1>{{ __('My league') }}</h1>
    </div>
</div>

<section class="xl-hero xl-tier-{{ $league['key'] }}">
    <span class="xl-shield" aria-hidden="true">{!! icon('shield') !!}</span>
    <div class="xl-hero-main">
        <small>{{ __('This week') }}</small>
        <h2>{{ $leagueNames[$league['key']] }}</h2>
        <p>
            @if ($me['rank'])
                {{ __('Rank #:rank of :n students', ['rank' => num($me['rank']), 'n' => num($me['members'])]) }}
            @else
                {{ __('Earn XP this week to get a rank among :n students.', ['n' => num($me['members'])]) }}
            @endif
        </p>
    </div>
    <dl class="xl-hero-nums">
        <div><dt>{{ __('This week') }}</dt><dd>{{ num($me['week_xp']) }} <em>XP</em></dd></div>
        <div><dt>{{ __('Total') }}</dt><dd>{{ num($me['xp']) }} <em>XP</em></dd></div>
    </dl>
    <div class="xl-next">
        @if ($league['next'])
            <span class="xl-bar" role="img" aria-label="{{ $league['pct'] }}%"><span style="width: {{ $league['pct'] }}%"></span></span>
            <small>{{ __(':n XP to :league', ['n' => num($league['to_next']), 'league' => $leagueNames[$league['next']]]) }}</small>
        @else
            <small>{{ __('You are in the top league.') }}</small>
        @endif
    </div>
</section>

<ol class="xl-ladder" aria-label="{{ __('Leagues') }}">
    @foreach (\App\Services\Xp::LEAGUES as $key => [$name, $min])
        @php $passed = $me['xp'] >= $min; @endphp
        <li class="xl-tier-{{ $key }} {{ $key === $league['key'] ? 'is-current' : '' }} {{ $passed ? 'is-passed' : '' }}">
            <span class="xl-dot" aria-hidden="true">{!! icon($passed ? 'shield' : 'lock') !!}</span>
            <strong>{{ __($name) }}</strong>
            <small>{{ num($min) }}+ XP</small>
        </li>
    @endforeach
</ol>

<div class="xl-grid">
    <section class="lc-block xl-race">
        <div class="lc-block-head"><h2>{{ __('Weekly race') }}</h2><small class="eg-muted">{{ __('Students of your league, ranked by XP earned since Saturday.') }}</small></div>
        @forelse ($top as $row)
            @php $p = $people[$row['user_id']] ?? null; $isMe = $row['user_id'] === auth()->id(); @endphp
            <div class="xl-row {{ $isMe ? 'is-me' : '' }} {{ $row['rank'] <= 3 ? 'is-top' : '' }}">
                <span class="xl-rank">#{{ num($row['rank']) }}</span>
                <span class="xl-avatar" aria-hidden="true">@if ($p?->avatarUrl())<img src="{{ $p->avatarUrl() }}" alt="" loading="lazy">@else{{ mb_substr($p?->name ?? '?', 0, 1) }}@endif</span>
                <span class="xl-name">{{ $isMe ? __('You') : ($p?->name ?? __('Student')) }}</span>
                <span class="xl-xp">{{ num($row['week_xp']) }} XP</span>
            </div>
        @empty
            <div class="xl-empty">{!! icon('trophy') !!}<p>{{ __('Nobody in this league has earned XP this week yet. Answer a few MCQs to lead the race.') }}</p>@if (Route::has('qb.fast'))<a href="{{ route('qb.fast') }}" class="tbtn tbtn-sm tbtn-purple">{{ __('Start practising') }}</a>@endif</div>
        @endforelse
        @if ($me['rank'] && $me['rank'] > count($top))
            <div class="xl-row is-me"><span class="xl-rank">#{{ num($me['rank']) }}</span><span class="xl-avatar" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span><span class="xl-name">{{ __('You') }}</span><span class="xl-xp">{{ num($me['week_xp']) }} XP</span></div>
        @endif
    </section>

    <div class="xl-side">
        <section class="lc-block">
            <div class="lc-block-head"><h2>{{ __('How to earn XP') }}</h2></div>
            <ul class="xl-earn">
                <li><span>{{ __('Correct MCQ in practice or the daily set') }}</span><b>+{{ \App\Services\Xp::POINTS['mcq_correct'] }}</b></li>
                <li><span>{{ __('Wrong MCQ (you still tried)') }}</span><b>+{{ \App\Services\Xp::POINTS['mcq_wrong'] }}</b></li>
                <li><span>{{ __("Today's question") }}</span><b>+{{ \App\Services\Xp::POINTS['daily_question'] }} / +{{ \App\Services\Xp::POINTS['daily_question'] + \App\Services\Xp::POINTS['daily_question_correct'] }}</b></li>
                <li><span>{{ __('Lesson completed') }}</span><b>+{{ \App\Services\Xp::POINTS['lesson'] }}</b></li>
                <li><span>{{ __('Exam, more for a higher score') }}</span><b>+{{ \App\Services\Xp::POINTS['exam'] }} to +{{ \App\Services\Xp::POINTS['exam'] + \App\Services\Xp::POINTS['exam_score_max'] }}</b></li>
            </ul>
            <small class="eg-muted">{{ __('Each question pays once a day; a lesson or exam pays once.') }}</small>
        </section>
        <section class="lc-block">
            <div class="lc-block-head"><h2>{{ __('Recent XP') }}</h2></div>
            @forelse ($recent as $e)
                <div class="xl-event"><span>{{ $sources[$e->source] ?? __('Activity') }}</span><small>{{ \Illuminate\Support\Carbon::parse($e->created_at)->diffForHumans() }}</small><b>+{{ num($e->points) }}</b></div>
            @empty
                <p class="eg-muted">{{ __('No XP yet.') }}</p>
            @endforelse
        </section>
    </div>
</div>
@endsection
