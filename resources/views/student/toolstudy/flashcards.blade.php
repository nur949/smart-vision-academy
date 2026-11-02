@extends('layouts.student')
@section('title', __('My flashcards'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-toolstudy.css') }}?v={{ filemtime(public_path('assets/site/mod-toolstudy.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div><small>{{ local_date(now(), 'l, d M Y') }}</small><h1>{{ __('My flashcards') }}</h1></div>
    <div class="ld-head-actions"><a href="{{ route('tools.study.flashcards') }}" class="tbtn tbtn-ghostdark">{!! icon('layers') !!} {{ __('All decks') }}</a></div>
</div>

<div class="ts-sumrow">
    <div><b>{{ num($dueToday) }}</b><span>{{ __('cards due today') }}</span></div>
    <div><b>{{ num($started) }}</b><span>{{ __('cards started') }}</span></div>
    <div><b>{{ num($decks->sum('cards_count') - $started) }}</b><span>{{ __('cards not started') }}</span></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Decks') }}</h2></div>
    @forelse ($decks->sortByDesc(fn ($d) => $stats[$d->id]['due'] ?? 0) as $deck)
        @php $s = $stats[$deck->id] ?? ['due' => 0, 'seen' => 0]; $new = max(0, $deck->cards_count - $s['seen']); @endphp
        <a href="{{ $deck->url() }}" class="lc-row ld-res">
            <span class="lc-l-ic">{!! icon('layers') !!}</span>
            <div class="lc-row-t">
                <strong>{{ $deck->label() }}</strong>
                <small>{{ __(':n cards', ['n' => num($deck->cards_count)]) }} · {{ __(':n new', ['n' => num($new)]) }}</small>
            </div>
            @if ($s['due'])<span class="ts-due">{{ __(':n due', ['n' => num($s['due'])]) }}</span>@elseif ($s['seen'])<span class="lc-chip">{{ __('Up to date') }}</span>@endif
            {!! icon('chevron-right', 'icon lc-l-go') !!}
        </a>
    @empty
        <p class="lc-empty">{{ __('No flashcard decks yet.') }}</p>
    @endforelse
</section>

<p class="ts-hint">{{ __('Rate each card honestly. Again brings it back in a few minutes, Easy pushes it days ahead.') }}</p>
@endsection
