@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Nursing flashcards with spaced repetition'))
@section('description', __('Free nursing flashcards for anatomy, drug names, medical abbreviations and microbiology. Sign in and hard cards come back sooner, easy ones later.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'Flashcards' => null], 'title' => '*Flashcards*', 'text' => 'Read the front, say the answer, then flip. Rate how well you knew it and the card comes back at the right time.'])
<section class="page-body"><div class="container">
    @auth
        <div class="ts-note">
            {!! icon('refresh') !!}
            <p>{{ __('Your progress is saved. Cards due today:') }} <b>{{ num($stats->sum('due')) }}</b></p>
            <a href="{{ route('student.flashcards') }}" class="btn btn-sm btn-outline">{{ __('My flashcards') }}</a>
        </div>
    @else
        <div class="ts-note">
            {!! icon('lock') !!}
            <p>{{ __('You can flip through every deck without an account. Sign in to get spaced repetition: each card returns just before you would forget it.') }}</p>
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline">{{ __('Sign in') }}</a>
        </div>
    @endauth

    <div class="ts-decks">
        @forelse ($decks as $deck)
            @php $s = $stats[$deck->id] ?? ['due' => 0, 'seen' => 0]; @endphp
            <a href="{{ $deck->url() }}" class="ts-deck">
                <span class="ts-deck-count"><b>{{ num($deck->cards_count) }}</b><small>{{ __('cards') }}</small></span>
                <span class="ts-deck-body">
                    <strong>{{ $deck->label() }}</strong>
                    @if ($deck->description)<span>{{ $deck->description }}</span>@endif
                    <span class="ts-deck-meta">
                        @if ($deck->subject)<span>{{ $deck->subject->label() }}</span>@endif
                        @auth
                            @if ($s['due'])<span class="ts-due">{{ __(':n due', ['n' => num($s['due'])]) }}</span>@endif
                            @if ($deck->cards_count - $s['seen'] > 0)<span>{{ __(':n new', ['n' => num($deck->cards_count - $s['seen'])]) }}</span>@endif
                        @endauth
                    </span>
                </span>
                {!! icon('arrow-right', 'icon ts-tool-go') !!}
            </a>
        @empty
            <div class="empty">{!! icon('layers') !!}<h3>{{ __('No decks yet') }}</h3><p>{{ __('Flashcard decks will appear here soon.') }}</p></div>
        @endforelse
    </div>
</div></section>
@endsection
