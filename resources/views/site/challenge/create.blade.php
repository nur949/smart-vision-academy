@extends('layouts.student')
@section('title', __('Create challenge'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-challenge.css') }}?v={{ filemtime(public_path('assets/site/mod-challenge.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-challenge.js') }}?v={{ filemtime(public_path('assets/site/mod-challenge.js')) }}" defer></script>@endpush

@php
    $ready = ($paper || $subject) && $pool >= \App\Services\Challenges::MIN_QUESTIONS;
    $defaultCount = min(\App\Services\Challenges::DEFAULT_QUESTIONS, $max);
    $mode = old('mode', 'invite');
    $seconds = (string) old('seconds', \App\Services\Challenges::DEFAULT_SECONDS);
    $count = (string) old('question_count', $defaultCount);
    $oldOpponent = old('opponent_id') ? \App\Models\User::where('role', 'student')->find((int) old('opponent_id')) : null;
    $modeHelp = [
        'invite' => __('Search a classmate by name or mobile number. They get a notification.'),
        'link' => __('Get a private link to send on Messenger or WhatsApp. The first student to open it and accept plays you.'),
        'public' => __('Anyone can find it in the Public tab. The first to accept becomes your opponent.'),
    ];
@endphp

@section('dash')
<div class="ch-page">
<div class="ld-head">
    <div><small>{{ __('Challenges') }}</small><h1>{{ __('Create challenge') }}</h1></div>
    <div class="ld-head-actions"><a href="{{ route('challenge.index') }}" class="tbtn tbtn-ghostdark">{!! icon('list') !!} {{ __('All challenges') }}</a></div>
</div>

<div class="ch-create">
<div>
    @if ($missingPaper)<div class="ch-note is-error" role="alert">{{ __('That paper is not available. Pick a subject instead.') }}</div>@endif

    <section class="ch-step" aria-labelledby="ch-s1">
        <h2 id="ch-s1"><span>{{ num(1) }}</span>{{ __('Questions from') }}</h2>
        @if ($paper)
            <div class="ch-source">
                <div><strong>{{ $paper->label() }}</strong><small>{{ $paper->institutionLine(true) ?: __('Question bank paper') }} · {{ trans_choice(':n MCQ with released answers|:n MCQs with released answers', (int) $pool, ['n' => num((int) $pool)]) }}</small></div>
                <a href="{{ route('challenge.create') }}">{{ __('Use a subject instead') }}</a>
            </div>
        @else
            <form method="GET" action="{{ route('challenge.create') }}" class="ch-pick">
                <label class="ch-f">
                    <span>{{ __('Subject') }}</span>
                    <select name="subject" class="select" required>
                        <option value="">{{ __('Choose a subject') }}</option>
                        @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected($subject?->id === $s->id)>{{ $s->label() }} ({{ num($counts[$s->id] ?? 0) }})</option>@endforeach
                    </select>
                </label>
                <label class="ch-f">
                    <span>{{ __('Topic') }}</span>
                    <select name="topic" class="select" @disabled(! $subject || $topics->isEmpty())>
                        <option value="">{{ __('All topics') }}</option>
                        @foreach ($topics as $t => $n)<option value="{{ $t }}" @selected($topic === $t)>{{ $t }} ({{ num($n) }})</option>@endforeach
                    </select>
                </label>
                <button type="submit" class="tbtn tbtn-ghostdark">{{ $subject ? __('Update') : __('Choose') }}</button>
            </form>
            @if ($subject && ! $topics->isEmpty() && ! $topic)<p class="ch-total">{{ __('Pick a topic and press Update to narrow the questions, or keep all topics.') }}</p>@endif
            @if ($subjects->isEmpty())<p class="ch-note">{{ __('No subject has enough questions with released answers yet.') }}</p>@endif
        @endif
        @if (($paper || $subject) && ! $ready)
            <p class="ch-note is-error" role="alert">{{ __('There are not enough questions with released answers here for a challenge. At least :n are needed.', ['n' => num(\App\Services\Challenges::MIN_QUESTIONS)]) }}</p>
        @endif
    </section>

    @if ($ready)
    <form method="POST" action="{{ route('challenge.store') }}" x-data="challengeForm" data-ch-once
          data-mode="{{ $mode }}" data-seconds="{{ $seconds }}" data-count="{{ $count }}"
          data-search-url="{{ route('challenge.students') }}" data-none-text="{{ __('No student found. Try the full mobile number.') }}"
          data-old-id="{{ $oldOpponent?->id }}" data-old-name="{{ $oldOpponent?->name }}">
        @csrf
        @if ($paper)
            <input type="hidden" name="source" value="paper"><input type="hidden" name="paper" value="{{ $paper->slug }}">
        @else
            <input type="hidden" name="source" value="subject"><input type="hidden" name="subject_id" value="{{ $subject->id }}">
            @if ($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
        @endif
        @foreach (['source', 'paper', 'subject_id', 'topic', 'challenge'] as $key)@error($key)<p class="ch-note is-error" role="alert">{{ $message }}</p>@enderror @endforeach

        <section class="ch-step" aria-labelledby="ch-s2">
            <h2 id="ch-s2"><span>{{ num(2) }}</span>{{ __('Questions and time') }}</h2>
            <label class="ch-f">
                <span>{{ __('Number of questions (:min to :max)', ['min' => num(\App\Services\Challenges::MIN_QUESTIONS), 'max' => num($max)]) }}</span>
                <input type="number" name="question_count" class="input ch-num" min="{{ \App\Services\Challenges::MIN_QUESTIONS }}" max="{{ $max }}" step="1" required x-model="count" inputmode="numeric">
            </label>
            @error('question_count')<p class="ch-err">{{ $message }}</p>@enderror

            <fieldset class="ch-seg ch-gap">
                <legend class="ch-f"><span>{{ __('Time for each question') }}</span></legend>
                @foreach (\App\Services\Challenges::SECONDS_PER_QUESTION as $s)
                    <label><input type="radio" name="seconds" value="{{ $s }}" x-model="seconds" @checked($seconds === (string) $s)>{{ $s % 60 === 0 ? __(':m min', ['m' => num($s / 60)]) : __(':s sec', ['s' => num($s)]) }}</label>
                @endforeach
            </fieldset>
            @error('seconds')<p class="ch-err">{{ $message }}</p>@enderror
            <p class="ch-total">{{ __('Total time for each player:') }} <b x-text="totalLabel">--:--</b></p>
        </section>

        <section class="ch-step" aria-labelledby="ch-s3">
            <h2 id="ch-s3"><span>{{ num(3) }}</span>{{ __('Opponent') }}</h2>
            <fieldset class="ch-modes">
                <legend class="sr-only">{{ __('Opponent') }}</legend>
                @foreach (\App\Models\Challenge::MODES as $key => $label)
                    <label><input type="radio" name="mode" value="{{ $key }}" x-model="mode" @checked($mode === $key)><strong>{{ __($label) }}</strong><small>{{ $modeHelp[$key] }}</small></label>
                @endforeach
            </fieldset>
            @error('mode')<p class="ch-err">{{ $message }}</p>@enderror

            <div x-show="isInvite">
                <input type="hidden" name="opponent_id" :value="pickedId" value="{{ $oldOpponent?->id }}">
                <div class="ch-search" x-show="noPick">
                    <label class="ch-f">
                        <span>{{ __('Find a student') }}</span>
                        <input type="search" class="input" x-model="query" @input="search" autocomplete="off" maxlength="60" placeholder="{{ __('Name or mobile number') }}">
                    </label>
                    <ul class="ch-results" data-ch-results hidden aria-live="polite"></ul>
                </div>
                <div class="ch-chosen" x-show="hasPick" x-cloak>
                    <span class="ch-av" aria-hidden="true">{!! icon('user') !!}</span>
                    <div><strong x-text="pickedName"></strong><small x-text="pickedHint"></small></div>
                    <button type="button" @click="clearPick">{{ __('Change') }}</button>
                </div>
                @error('opponent_id')<p class="ch-err">{{ $message }}</p>@enderror
            </div>
        </section>

        <div class="ch-submit">
            <button type="submit" class="tbtn tbtn-purple">{!! icon('trophy') !!} {{ __('Create challenge') }}</button>
            <span class="ch-muted">{{ __('You can play your turn right after.') }}</span>
        </div>
    </form>
    @endif
</div>

<aside class="ch-rules" aria-labelledby="ch-rules">
    <h2 id="ch-rules">{{ __('How it works') }}</h2>
    <ol>
        <li>{{ __('Both players get the same questions in the same order.') }}</li>
        <li>{{ __('The clock starts at the first question and keeps running if you close the page.') }}</li>
        <li>{{ __('One answer per question. You cannot go back.') }}</li>
        <li>{{ __('More correct answers wins. On equal marks, the shorter time wins.') }}</li>
        <li>{{ __('Each player has :h hours to play. Answers and explanations open when both are done.', ['h' => num(\App\Services\Challenges::expiryHours())]) }}</li>
    </ol>
</aside>
</div>
</div>
@endsection
