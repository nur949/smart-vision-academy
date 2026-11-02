@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Pomodoro study timer'))
@section('description', __('Free Pomodoro timer for study: 25 minutes of focus and 5 minutes of rest, with custom lengths and a soft beep. Keeps time when you switch tabs or apps.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'Pomodoro timer' => null], 'title' => '*Pomodoro* timer', 'text' => 'Study for one block with your phone face down. Rest when it beeps. After four blocks, take a longer break.'])
@php
    $strings = ['focus' => __('Focus'), 'short' => __('Short break'), 'long' => __('Long break'), 'start' => __('Start'), 'pause' => __('Pause'), 'resume' => __('Resume'), 'done' => __('Time is up'), 'count' => __('Focus blocks finished today: :n')];
@endphp
<section class="page-body"><div class="container">
    <div class="ts-pomo" data-ts-pomo data-t="{{ json_encode($strings) }}">
        <div class="ts-pomo-main">
            <div class="ts-pomo-modes" role="group" aria-label="{{ __('Timer type') }}">
                <button type="button" class="active" data-mode="focus">{{ __('Focus') }}</button>
                <button type="button" data-mode="short">{{ __('Short break') }}</button>
                <button type="button" data-mode="long">{{ __('Long break') }}</button>
            </div>
            <div class="ts-pomo-clock" data-clock role="timer" aria-live="off">25:00</div>
            <div class="ts-pomo-ring"><span data-ring></span></div>
            <div class="ts-controls">
                <button type="button" class="btn btn-primary ts-wide" data-toggle>{{ __('Start') }}</button>
                <button type="button" class="btn btn-outline" data-reset aria-label="{{ __('Reset') }}">{!! icon('refresh') !!} {{ __('Reset') }}</button>
                <button type="button" class="btn btn-outline" data-skip>{{ __('Skip') }}</button>
            </div>
            <p class="ts-pomo-count" data-count aria-live="polite"></p>
        </div>

        <form class="ts-panel ts-pomo-settings" data-settings>
            <h2>{{ __('Lengths in minutes') }}</h2>
            <div class="ts-pomo-fields">
                <div class="field"><label for="pm-focus">{{ __('Focus') }}</label><input id="pm-focus" class="input" type="number" inputmode="numeric" min="1" max="120" value="25" data-len="focus"></div>
                <div class="field"><label for="pm-short">{{ __('Short break') }}</label><input id="pm-short" class="input" type="number" inputmode="numeric" min="1" max="60" value="5" data-len="short"></div>
                <div class="field"><label for="pm-long">{{ __('Long break') }}</label><input id="pm-long" class="input" type="number" inputmode="numeric" min="1" max="60" value="15" data-len="long"></div>
            </div>
            <label class="ts-check"><input type="checkbox" data-sound checked> {{ __('Beep when time is up') }}</label>
            <label class="ts-check"><input type="checkbox" data-auto> {{ __('Start the next block automatically') }}</label>
            <p class="ts-hint">{{ __('On iPhone, keep the ringer on to hear the beep. The timer keeps correct time even if the screen locks.') }}</p>
        </form>
    </div>
</div></section>
@endsection
