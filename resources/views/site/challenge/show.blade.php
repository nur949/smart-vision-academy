@extends('layouts.student')
@section('title', __('Challenge'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-challenge.css') }}?v={{ filemtime(public_path('assets/site/mod-challenge.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-challenge.js') }}?v={{ filemtime(public_path('assets/site/mod-challenge.js')) }}" defer></script>@endpush

@php
    $user = auth()->user();
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $creatorRow = $challenge->players->firstWhere('role', 'creator');
    $opponentRow = $challenge->players->firstWhere('role', 'opponent');
    $finished = $challenge->status === 'finished';
    // A side shows its numbers to its own player once done, and to everyone once the challenge is closed.
    $sideState = function ($row) use ($closed, $user) {
        if (! $row) {
            return [__('Not joined yet'), null];
        }
        $own = $row->user_id === $user->id;
        if ($row->isDone() && ($closed || $own)) {
            return [$row->hasStarted() ? __('Played in :t', ['t' => $row->timeLabel()]) : __('Did not play'), $row->correct];
        }
        if (! $row->hasStarted()) {
            return [$closed ? __('Did not play') : __('Not played yet'), $closed ? 0 : null];
        }

        return [$row->isDone() ? __('Played') : __('Playing now'), null];
    };
    $sides = [
        ['user' => $challenge->creator, 'row' => $creatorRow, 'label' => __('Created by')],
        ['user' => $challenge->opponent, 'row' => $opponentRow, 'label' => __('Opponent')],
    ];
    $canPlay = $me && ! $me->isDone() && $challenge->isOpen() && $challenge->expires_at->isFuture()
        && ($me->role === 'creator' || $challenge->status === 'active');
    if ($me && $me->isPlaying() && $challenge->isOpen()) {
        $canPlay = true;
    }
@endphp

@section('dash')
<div class="ch-page">
<div class="ld-head">
    <div><small>{{ __('Challenge') }} · <code>{{ $challenge->code }}</code></small><h1>{{ $challenge->title() }}</h1></div>
    <div class="ld-head-actions"><a href="{{ route('challenge.index') }}" class="tbtn tbtn-ghostdark">{!! icon('list') !!} {{ __('All challenges') }}</a></div>
</div>
<div class="ch-head-meta">
    @include('site.challenge.partials.status', ['challenge' => $challenge])
    <span>{{ trans_choice(':n question|:n questions', $challenge->question_count, ['n' => num($challenge->question_count)]) }}</span>
    <span>{{ $challenge->minutesLabel() }}</span>
    <span>{{ __(\App\Models\Challenge::MODES[$challenge->mode] ?? $challenge->mode) }}</span>
    @if ($challenge->isOpen())<span>{{ __('Open until :t', ['t' => local_date($challenge->expires_at, 'd M Y, h:i A')]) }}</span>@endif
</div>

@error('challenge')<div class="ch-note is-error" role="alert">{{ $message }}</div>@enderror

@if ($finished)
    <p class="ch-verdict">
        @if ($challenge->is_draw){{ __('A draw: same marks and the same time.') }}
        @elseif ($challenge->winner_id === $user->id){{ __('You won this challenge.') }}
        @elseif ($me){{ __(':name won this challenge.', ['name' => $challenge->winner?->name ?? __('Your opponent')]) }}
        @else{{ __(':name won this challenge.', ['name' => $challenge->winner?->name ?? '-']) }}@endif
    </p>
@elseif ($challenge->status === 'expired')
    <p class="ch-note">{{ __('This challenge expired before it could be played.') }}</p>
@elseif ($challenge->status === 'declined')
    <p class="ch-note">{{ __('The invitation was declined.') }}</p>
@elseif ($challenge->status === 'cancelled')
    <p class="ch-note">{{ __('This challenge was cancelled.') }}</p>
@endif

<div class="ch-versus">
    @foreach ($sides as $i => $side)
        @php [$state, $score] = $sideState($side['row']); @endphp
        @if ($i === 1)<div class="ch-mid" aria-hidden="true">VS</div>@endif
        <div class="ch-side {{ $finished && $side['user'] && $challenge->winner_id === $side['user']->id ? 'is-win' : '' }}">
            <span class="ch-av" aria-hidden="true">{{ $side['user'] ? initials($side['user']->name) : '?' }}</span>
            <div>
                <small>{{ $side['label'] }}</small>
                <strong>{{ $side['user'] ? ($side['user']->id === $user->id ? __('You') : $side['user']->name) : ($challenge->mode === 'public' ? __('Anyone who accepts') : __('Whoever opens the link')) }}</strong>
                <small>{{ $state }}</small>
                @if ($score !== null)<span class="ch-score">{{ num($score) }}/{{ num($challenge->question_count) }}</span>@endif
            </div>
        </div>
    @endforeach
</div>

<div class="ch-actions">
    @if ($canAccept)
        <form method="POST" action="{{ route('challenge.accept', $challenge->code) }}" data-ch-once>@csrf<button type="submit" class="tbtn tbtn-purple">{!! icon('check') !!} {{ __('Accept challenge') }}</button></form>
        @if ($challenge->mode === 'invite')
            <form method="POST" action="{{ route('challenge.decline', $challenge->code) }}" data-ch-once data-ch-confirm="{{ __('Decline this challenge?') }}">@csrf<button type="submit" class="tbtn tbtn-ghostdark">{{ __('Decline') }}</button></form>
        @endif
    @elseif ($canPlay)
        <form method="POST" action="{{ route('challenge.start', $challenge->code) }}" data-ch-once @unless ($me->hasStarted()) data-ch-confirm="{{ __('The clock starts now and keeps running until you finish. Ready?') }}" @endunless>
            @csrf<button type="submit" class="tbtn tbtn-purple">{!! icon('play') !!} {{ $me->hasStarted() ? __('Resume') : __('Start my turn') }}</button>
        </form>
    @endif
    @if ($challenge->creator_id === $user->id && $challenge->status === 'waiting')
        <form method="POST" action="{{ route('challenge.cancel', $challenge->code) }}" data-ch-once data-ch-confirm="{{ __('Cancel this challenge?') }}">@csrf<button type="submit" class="tbtn tbtn-ghostdark">{{ __('Cancel challenge') }}</button></form>
    @endif
</div>

@if ($me && $me->isDone() && $challenge->isOpen())
    <p class="ch-note">{{ __('Your answers are in. The other score, the answers and explanations open when your opponent has played or the time to play is over.') }}</p>
@endif

@if ($shareUrl)
    <div class="ch-share" x-data="challengeShare" data-copy-text="{{ __('Copy link') }}" data-copied-text="{{ __('Copied') }}">
        <label for="ch-link">{{ __('Send this link to the student you want to play. The first to accept takes the seat.') }}</label>
        <input id="ch-link" type="text" class="input" value="{{ $shareUrl }}" readonly>
        <button type="button" class="tbtn tbtn-ghostdark" @click="copy"><span x-text="label">{{ __('Copy link') }}</span></button>
    </div>
@endif

@if ($reveal && $me)
    @php
        $rows = [[__('Correct'), 'correct'], [__('Wrong'), 'wrong'], [__('Unanswered'), 'unanswered']];
        $otherName = $other ? ($other->user_id === $challenge->creator_id ? $challenge->creator?->name : $challenge->opponent?->name) : null;
    @endphp
    <div class="ch-table-wrap">
        <table class="ch-table">
            <thead><tr><th scope="col"></th><th scope="col" class="num">{{ __('You') }}</th>@if ($other)<th scope="col" class="num">{{ $otherName }}</th>@endif</tr></thead>
            <tbody>
                @foreach ($rows as [$label, $field])
                    <tr><th scope="row">{{ $label }}</th><td class="num">{{ num($me->{$field}) }}</td>@if ($other)<td class="num">{{ $other->hasStarted() ? num($other->{$field}) : '-' }}</td>@endif</tr>
                @endforeach
                <tr><th scope="row">{{ __('Time taken') }}</th><td class="num">{{ $me->timeLabel() }}</td>@if ($other)<td class="num">{{ $other->timeLabel() }}</td>@endif</tr>
            </tbody>
        </table>
    </div>

    <h2 class="ch-h2">{{ __('Answers and explanations') }}</h2>
    <ol class="ch-review">
        @foreach ($review as $r)
            @php $q = $r['q']; $right = $r['item']->correct_option; $mine = $r['mine']?->selected_option; $theirs = $r['theirs']?->selected_option; @endphp
            <li class="ch-rq">
                <div class="ch-rq-t"><span>{{ num($r['item']->position) }}.</span><div><p>{{ $q?->question ?? __('This question was removed.') }}</p>@if ($q?->image)<img src="{{ media($q->image) }}" alt="" loading="lazy" class="ch-img">@endif</div></div>
                @if ($q && is_array($q->options))
                    <ul class="ch-opts">
                        @foreach ($q->options as $i => $opt)
                            <li class="ch-opt {{ $i === $right ? 'is-right' : ($i === $mine ? 'is-wrong' : '') }}">
                                <b>{{ $letters[$i] ?? $i + 1 }}.</b><span>{{ $opt }}</span>
                                <span class="ch-tags">
                                    @if ($i === $right)<span class="ch-tag">{{ __('Correct answer') }}</span>@endif
                                    @if ($i === $mine)<span class="ch-tag">{{ __('You') }}</span>@endif
                                    @if ($other && $i === $theirs)<span class="ch-tag">{{ $otherName }}</span>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($mine === null)<p class="ch-rq-foot">{{ __('You did not answer this one.') }}</p>@endif
                @if ($q?->explanation)<div class="ch-expl"><strong>{{ __('Explanation') }}</strong>{{ $q->explanation }}</div>@endif
            </li>
        @endforeach
    </ol>
@endif
</div>
@endsection
