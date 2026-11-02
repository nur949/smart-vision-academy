@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __(':deck flashcards', ['deck' => $deck->label()]))
@section('description', $deck->description ?: __('Free flashcards for nursing students: :deck.', ['deck' => $deck->label()]))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'Flashcards' => route('tools.study.flashcards'), $deck->label() => null], 'title' => $deck->label(), 'text' => $deck->description])
@php
    $strings = [
        'answer' => __('Answer'), 'question' => __('Question'),
        'saved' => __('Next review: :date'), 'again' => __('You will see this card again in a few minutes.'),
        'failed' => __('Could not save. Please try again.'),
        'left' => __(':n left'),
    ];
@endphp
<section class="page-body"><div class="container ts-narrow">
    <div class="ts-modes" role="tablist">
        @auth
            <a href="{{ $deck->url() }}" class="{{ $browse ? '' : 'active' }}" role="tab" aria-selected="{{ $browse ? 'false' : 'true' }}">{{ __('Review') }}</a>
            <a href="{{ $deck->url() }}?mode=browse" class="{{ $browse ? 'active' : '' }}" role="tab" aria-selected="{{ $browse ? 'true' : 'false' }}">{{ __('Browse all :n', ['n' => num($cards->count())]) }}</a>
        @else
            <span class="ts-modes-note">{!! icon('lock') !!} <a href="{{ route('login') }}">{{ __('Sign in') }}</a> {{ __('to save your progress with spaced repetition.') }}</span>
        @endauth
    </div>

    @if (! $browse)
        <p class="ts-deck-stats">
            <span><b>{{ num($stats['due']) }}</b> {{ __('due now') }}</span>
            <span><b>{{ num($stats['new']) }}</b> {{ __('not started') }}</span>
        </p>
    @endif

    @if (count($player))
        <div class="ts-player" data-ts-flash data-mode="{{ $browse ? 'browse' : 'review' }}" data-cards="{{ json_encode($player) }}" data-t="{{ json_encode($strings) }}" @auth data-review-url="{{ route('student.flashcards.review', ['card' => '__CARD__']) }}" @endauth>
            <div class="ts-bar"><span class="ts-bar-fill" data-bar></span></div>
            <p class="ts-pos" data-pos aria-live="polite"></p>

            <button type="button" class="ts-card" data-card aria-label="{{ __('Flip card') }}">
                <span class="ts-face ts-front"><small>{{ __('Question') }}</small><span class="ts-face-text" data-front></span></span>
                <span class="ts-face ts-back"><small>{{ __('Answer') }}</small><img data-img alt="" hidden><span class="ts-face-text" data-back></span></span>
            </button>

            @if ($browse)
                <div class="ts-controls">
                    <button type="button" class="btn btn-outline" data-prev aria-label="{{ __('Previous card') }}">{!! icon('arrow-left') !!}</button>
                    <button type="button" class="btn btn-primary" data-flip>{{ __('Flip') }}</button>
                    <button type="button" class="btn btn-outline" data-next aria-label="{{ __('Next card') }}">{!! icon('arrow-right') !!}</button>
                    <button type="button" class="btn btn-outline" data-shuffle>{!! icon('refresh') !!} {{ __('Shuffle') }}</button>
                </div>
                <p class="ts-hint">{{ __('Keyboard: Space to flip, arrow keys to move.') }}</p>
            @else
                <div class="ts-controls" data-show-row>
                    <button type="button" class="btn btn-primary ts-wide" data-flip>{{ __('Show answer') }}</button>
                </div>
                <div class="ts-rate" data-rate-row hidden>
                    <button type="button" class="ts-rate-btn r-again" data-rate="again"><b>{{ __('Again') }}</b><small>{{ __('Forgot') }}</small></button>
                    <button type="button" class="ts-rate-btn r-hard" data-rate="hard"><b>{{ __('Hard') }}</b><small>{{ __('Struggled') }}</small></button>
                    <button type="button" class="ts-rate-btn r-good" data-rate="good"><b>{{ __('Good') }}</b><small>{{ __('Remembered') }}</small></button>
                    <button type="button" class="ts-rate-btn r-easy" data-rate="easy"><b>{{ __('Easy') }}</b><small>{{ __('Instantly') }}</small></button>
                </div>
                <p class="ts-hint" data-msg aria-live="polite">{{ __('Keyboard: Space to show the answer, then 1 to 4 to rate.') }}</p>
            @endif

            <div class="ts-done" data-done hidden>
                {!! icon('check-circle') !!}
                <h3>{{ __('Session complete') }}</h3>
                <p>{{ __('Come back tomorrow for the next cards. Short daily sessions beat one long night before the exam.') }}</p>
                <div class="ts-done-actions">
                    <a href="{{ route('tools.study.flashcards') }}" class="btn btn-outline">{{ __('Other decks') }}</a>
                    @auth<a href="{{ route('student.flashcards') }}" class="btn btn-primary">{{ __('My flashcards') }}</a>@endauth
                </div>
            </div>
        </div>
    @elseif (! $browse && $cards->count())
        <div class="empty">
            {!! icon('check-circle') !!}
            <h3>{{ __('All caught up') }}</h3>
            <p>@if ($stats['next']){{ __('The next card is due on :date.', ['date' => local_date($stats['next'], 'd M Y')]) }}@else{{ __('Nothing is due right now.') }}@endif</p>
            <a href="{{ $deck->url() }}?mode=browse" class="btn btn-outline">{{ __('Browse all cards') }}</a>
        </div>
    @else
        <div class="empty">{!! icon('layers') !!}<h3>{{ __('This deck has no cards yet') }}</h3></div>
    @endif
</div></section>
@endsection
