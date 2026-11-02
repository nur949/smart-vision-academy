@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Daily 10 MCQ'))
@section('description', __('Ten mixed MCQ every day from the Smart Vision question bank, with instant answers and explanations.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-exampro.js') }}?v={{ filemtime(public_path('assets/site/mod-exampro.js')) }}" defer></script>@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), 'Daily MCQ' => null], 'title' => 'Daily 10 MCQ', 'text' => 'A new mixed set every day. Pick an answer to see if you are right.'])
<section class="page-body"><div class="container">
@php
    $mine = $result?->answers ?? [];
    $L = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
@endphp
<div class="ep-daily" x-data="epDaily" data-url="{{ route('exampro.daily.check') }}" data-total="{{ $questions->count() }}" data-score="{{ $result?->score ?? 0 }}" data-answered="{{ count($mine) }}" data-saved="{{ auth()->check() ? 1 : 0 }}">
    <div class="ep-daily-main">
        <div class="ep-daily-bar">
            <strong>{{ local_date(now(), 'l, d M Y') }}</strong>
            <span class="ep-score" aria-live="polite"><span x-text="scoreText">{{ num($result?->score ?? 0) }} / {{ num($questions->count()) }}</span></span>
        </div>
        @forelse ($questions as $i => $q)
            @php $picked = array_key_exists((string) $q->id, $mine) ? (int) $mine[(string) $q->id] : null; @endphp
            <article class="ep-q {{ $picked !== null ? 'is-done' : '' }}" data-q="{{ $q->id }}">
                <div class="ep-q-head"><span class="ep-q-n">{{ num($i + 1) }}</span>@if ($q->subject)<small>{{ is_bn() && $q->subject->name_bn ? $q->subject->name_bn : $q->subject->name }}</small>@endif</div>
                <p class="ep-q-text">{{ $q->question }}</p>
                @if ($q->image)<img src="{{ media($q->image) }}" alt="" class="ep-q-img" loading="lazy">@endif
                <div class="ep-opts">
                    @foreach ($q->options ?? [] as $oi => $opt)
                        @php $cls = $picked === null ? '' : ($oi === (int) $q->correct_option ? 'is-right' : ($oi === $picked ? 'is-wrong' : '')); @endphp
                        <button type="button" class="ep-opt {{ $cls }}" data-q="{{ $q->id }}" data-o="{{ $oi }}" @click="pick" @disabled($picked !== null)><span class="l">{{ $L[$oi] ?? $oi + 1 }}</span><span>{{ $opt }}</span></button>
                    @endforeach
                </div>
                <p class="ep-explain" @if ($picked === null || ! $q->explanation) hidden @endif>@if ($picked !== null && $q->explanation)<b>{{ __('Explanation') }}</b> {{ $q->explanation }}@endif</p>
            </article>
        @empty
            <div class="empty">{!! icon('zap') !!}<h3>{{ __('Today\'s set is being prepared') }}</h3></div>
        @endforelse
        <p class="ep-error" x-show="error" x-text="error" style="display:none"></p>
    </div>

    <aside class="ep-daily-side">
        @auth
            <div class="ep-side-card">
                <h3>{{ __('Daily reminder') }}</h3>
                <p class="muted small">{{ auth()->user()->daily_mcq_alerts ? __('You get a notice every morning when the set is ready.') : __('Get a notice every morning when the set is ready.') }}</p>
                <form method="POST" action="{{ route('exampro.daily.alerts') }}">@csrf
                    <input type="hidden" name="on" value="{{ auth()->user()->daily_mcq_alerts ? 0 : 1 }}">
                    <button class="btn btn-outline btn-sm btn-block">{{ auth()->user()->daily_mcq_alerts ? __('Turn off reminders') : __('Remind me daily') }}</button>
                </form>
            </div>
            @if ($recent->isNotEmpty())
                <div class="ep-side-card">
                    <h3>{{ __('Last 7 days') }}</h3>
                    <ul class="ep-recent">
                        @foreach ($recent as $r)<li><span>{{ local_date($r->date, 'D, d M') }}</span><b>{{ num($r->score) }}/{{ num($r->total) }}</b></li>@endforeach
                    </ul>
                </div>
            @endif
        @else
            <div class="ep-side-card">
                <h3>{{ __('Save your score') }}</h3>
                <p class="muted small">{{ __('Log in to keep your daily scores and get a reminder each morning.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm btn-block">{{ __('Log in') }}</a>
            </div>
        @endauth
        <div class="ep-side-card">
            <h3>{{ __('Want more?') }}</h3>
            <p class="muted small">{{ __('Practise by subject and topic in the question bank.') }}</p>
            <a href="{{ route('qb.subjects') }}" class="btn btn-outline btn-sm btn-block">{{ __('Question bank') }}</a>
        </div>
    </aside>
</div>
</div></section>
@endsection
