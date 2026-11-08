@extends('layouts.student')
@section('title', __('Challenges'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-challenge.css') }}?v={{ filemtime(public_path('assets/site/mod-challenge.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-challenge.js') }}?v={{ filemtime(public_path('assets/site/mod-challenge.js')) }}" defer></script>@endpush

@php
    $me = auth()->user();
    $tabs = \App\Http\Controllers\Student\ChallengeController::TABS;
    $empty = [
        'all' => __('No challenge yet. Pick a paper or a subject and challenge a classmate.'),
        'mine' => __('You have not made a challenge yet.'),
        'invites' => __('No invitation waiting for you.'),
        'public' => __('No open challenge right now. Post one and someone will take it.'),
    ];
@endphp

@section('dash')
<div class="ch-page">
<div class="ld-head">
    <div><small>{{ __('Question Bank') }}</small><h1>{{ __('Challenges') }}</h1></div>
    <div class="ld-head-actions">
        <a href="{{ route('challenge.create') }}" class="tbtn tbtn-purple">{!! icon('plus') !!} {{ __('Create challenge') }}</a>
    </div>
</div>

<p class="ch-lead">{{ __('Two students, the same questions, the same time. More correct answers wins; on equal marks the faster player wins. Answers and explanations open when both have played.') }}</p>

<ul class="ch-record" aria-label="{{ __('Your record') }}">
    <li><b>{{ num($record['played']) }}</b>{{ __('played') }}</li>
    <li><b>{{ num($record['won']) }}</b>{{ __('won') }}</li>
    <li><b>{{ num($record['drawn']) }}</b>{{ __('drawn') }}</li>
</ul>

<div class="ch-bar">
    <nav class="ch-tabs" aria-label="{{ __('Challenge lists') }}">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('challenge.index', array_filter(['tab' => $key === 'all' ? null : $key, 'won' => $won ? 1 : null])) }}" class="{{ $tab === $key ? 'is-on' : '' }}" @if ($tab === $key) aria-current="page" @endif>
                {{ __($label) }}@if ($key === 'invites' && $invites)<span class="ch-count" aria-label="{{ __(':n waiting', ['n' => num($invites)]) }}">{{ num($invites) }}</span>@endif
            </a>
        @endforeach
    </nav>
    <a href="{{ route('challenge.index', array_filter(['tab' => $tab === 'all' ? null : $tab, 'won' => $won ? null : 1])) }}" class="ch-won {{ $won ? 'is-on' : '' }}" role="switch" aria-checked="{{ $won ? 'true' : 'false' }}"><span aria-hidden="true"></span>{{ __('Won only') }}</a>
</div>

@if ($challenges->isEmpty())
    <div class="ch-empty">
        <p>{{ $won ? __('No win in this list yet.') : $empty[$tab] }}</p>
        @unless ($won)<a href="{{ route('challenge.create') }}" class="tbtn tbtn-ghostdark tbtn-sm">{{ __('Create challenge') }}</a>@endunless
    </div>
@else
    <ul class="ch-list">
        @foreach ($challenges as $c)
            @php
                $mine = $c->playerFor($me);
                $rival = $c->creator_id === $me->id ? $c->opponent : $c->creator;
                $action = match (true) {
                    $c->status === 'waiting' && $c->creator_id !== $me->id => __('Open to accept'),
                    $mine && $mine->isPlaying() && $c->isOpen() => __('Resume'),
                    $mine && ! $mine->hasStarted() && $c->isOpen() => __('Play your turn'),
                    $c->status === 'finished' => __('See result'),
                    default => __('Open'),
                };
            @endphp
            <li class="ch-row">
                <div>
                    <h3><a href="{{ route('challenge.show', $c->code) }}">{{ $c->title() }}</a></h3>
                    <div class="ch-meta">
                        <span>{{ trans_choice(':n question|:n questions', $c->question_count, ['n' => num($c->question_count)]) }}</span>
                        <span>{{ $c->minutesLabel() }}</span>
                        <span>{{ __(\App\Models\Challenge::MODES[$c->mode] ?? $c->mode) }}</span>
                        @if ($c->isOpen())<span>{{ __('Open until :t', ['t' => local_date($c->expires_at, 'd M, h:i A')]) }}</span>@else<span>{{ local_date($c->created_at, 'd M Y, h:i A') }}</span>@endif
                    </div>
                </div>
                <div class="ch-vs">
                    @if ($c->creator_id === $me->id)
                        <small>{{ __('You challenged') }}</small>
                        @if ($rival)<b class="{{ $c->winner_id === $rival->id ? 'is-win' : '' }}">{{ $rival->name }}</b>@else{{ __('Anyone who accepts') }}@endif
                    @else
                        <small>{{ __('Challenge from') }}</small>
                        <b class="{{ $rival && $c->winner_id === $rival->id ? 'is-win' : '' }}">{{ $rival?->name ?? __('Removed account') }}</b>
                    @endif
                    @if ($c->status === 'finished')<small>{{ $c->is_draw ? __('Draw') : ($c->winner_id === $me->id ? __('You won') : __('You lost')) }}</small>@endif
                </div>
                <div class="ch-row-end">
                    @include('site.challenge.partials.status', ['challenge' => $c])
                    @if ($c->mode === 'invite' && $c->opponent_id === $me->id && $c->status === 'waiting' && $c->expires_at->isFuture())
                        <div class="ch-inline">
                            <form method="POST" action="{{ route('challenge.accept', $c->code) }}" data-ch-once>@csrf<button type="submit" class="tbtn tbtn-purple tbtn-sm">{{ __('Accept') }}</button></form>
                            <form method="POST" action="{{ route('challenge.decline', $c->code) }}" data-ch-once data-ch-confirm="{{ __('Decline this challenge?') }}">@csrf<button type="submit" class="tbtn tbtn-ghostdark tbtn-sm">{{ __('Decline') }}</button></form>
                        </div>
                    @else
                        <a href="{{ route('challenge.show', $c->code) }}" class="link-arrow">{{ $action }} {!! icon('arrow-right') !!}</a>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    {{ $challenges->links() }}
@endif
</div>
@endsection
