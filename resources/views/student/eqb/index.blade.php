@extends('layouts.student')
@section('title', __('Question paper builder'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-eqb.css') }}?v={{ filemtime(public_path('assets/site/mod-eqb.css')) }}">@endpush
@push('scripts')<script src="{{ asset('assets/site/mod-eqb.js') }}?v={{ filemtime(public_path('assets/site/mod-eqb.js')) }}" defer></script>@endpush

@php
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $active = collect($filters)->filter(fn ($v) => $v !== null && $v !== '')->count();
@endphp

@section('dash')
<div class="ld-head">
    <div><small>{{ __('Question Bank') }}</small><h1>{{ __('Question paper builder') }}</h1></div>
    <div class="ld-head-actions">
        <a href="{{ route('student.eqb.papers') }}" class="tbtn tbtn-ghostdark">{!! icon('list') !!} {{ __('My papers') }}</a>
    </div>
</div>

<p class="eq-lead">{{ __('Pick questions from the bank, then set the title, time and marks. Print the paper or save it as PDF, with an answer key if you have Pro.') }}</p>

@include('student.eqb.partials.bar')

<form method="GET" action="{{ route('student.eqb.index') }}" class="eq-filters" role="search">
    <label class="eq-f eq-f-q">
        <span>{{ __('Search') }}</span>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" class="input" maxlength="120" placeholder="{{ __('Words from the question') }}">
    </label>
    <label class="eq-f">
        <span>{{ __('Subject') }}</span>
        <select name="subject" class="select">
            <option value="">{{ __('All subjects') }}</option>
            @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((string) ($filters['subject'] ?? '') === (string) $s->id)>{{ $s->label() }}</option>@endforeach
        </select>
    </label>
    <label class="eq-f">
        <span>{{ __('Category') }}</span>
        <select name="category" class="select">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as [$cat, $depth])<option value="{{ $cat->id }}" @selected((string) ($filters['category'] ?? '') === (string) $cat->id)>{{ $depth ? '- ' : '' }}{{ $cat->label() }}</option>@endforeach
        </select>
    </label>
    <label class="eq-f">
        <span>{{ __('Institution') }}</span>
        <select name="institution" class="select">
            <option value="">{{ __('All institutions') }}</option>
            @foreach ($institutions as $i)<option value="{{ $i->id }}" @selected((string) ($filters['institution'] ?? '') === (string) $i->id)>{{ $i->label() }}</option>@endforeach
        </select>
    </label>
    <label class="eq-f">
        <span>{{ __('Job post') }}</span>
        <select name="post" class="select">
            <option value="">{{ __('All posts') }}</option>
            @foreach ($posts as $p)<option value="{{ $p->id }}" @selected((string) ($filters['post'] ?? '') === (string) $p->id)>{{ $p->label() }}</option>@endforeach
        </select>
    </label>
    <label class="eq-f">
        <span>{{ __('Type') }}</span>
        <select name="type" class="select">
            <option value="">{{ __('MCQ and written') }}</option>
            <option value="mcq" @selected(($filters['type'] ?? '') === 'mcq')>{{ __('MCQ') }}</option>
            <option value="written" @selected(($filters['type'] ?? '') === 'written')>{{ __('Written (CQ)') }}</option>
        </select>
    </label>
    <div class="eq-f-acts">
        <button class="tbtn tbtn-purple">{!! icon('filter') !!} {{ __('Show questions') }}</button>
        @if ($active)<a href="{{ route('student.eqb.index') }}" class="tbtn tbtn-ghostdark">{{ __('Clear filters') }}</a>@endif
    </div>
</form>

<div class="eq-results-head">
    <h2>{{ __(':n questions found', ['n' => num($questions->total())]) }}</h2>
    @if ($questions->count())
        <form method="POST" action="{{ route('student.eqb.basket.many') }}" data-eqb-form>
            @csrf
            @foreach ($questions as $q)<input type="hidden" name="ids[]" value="{{ $q->id }}">@endforeach
            <button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('plus') !!} {{ __('Add all on this page') }}</button>
        </form>
    @endif
</div>

@if ($questions->count())
    <ol class="eq-list">
        @foreach ($questions as $q)
            @php $in = in_array($q->id, $basket, true); @endphp
            <li class="eq-item {{ $in ? 'is-in' : '' }}" data-eqb-item data-qid="{{ $q->id }}">
                <div class="eq-item-meta">
                    <span class="eq-type">{{ $q->isMcq() ? __('MCQ') : __('Written') }}</span>
                    @if ($q->subject)<span>{{ $q->subject->label() }}</span>@endif
                    @if ($q->topic)<span>{{ $q->topic }}</span>@endif
                    @if (! $q->isMcq() && (float) $q->marks > 0)<span>{{ __(':n marks', ['n' => num((float) $q->marks)]) }}</span>@endif
                </div>
                <p class="eq-item-text">{{ $q->question }}</p>
                @if ($q->image)<img src="{{ media($q->image) }}" alt="" loading="lazy" class="eq-item-img">@endif
                @if ($q->isMcq() && $q->options)
                    <ol class="eq-opts">@foreach ($q->options as $i => $opt)<li><b>{{ $letters[$i] ?? ($i + 1) }}.</b> {{ $opt }}</li>@endforeach</ol>
                @endif
                <button type="button" class="eq-toggle" data-eqb-toggle="{{ route('student.eqb.basket.toggle', $q) }}" aria-pressed="{{ $in ? 'true' : 'false' }}" data-label-add="{{ __('Add to paper') }}" data-label-added="{{ __('In paper') }}">
                    <span class="eq-toggle-ic" aria-hidden="true">{!! icon('plus') !!}{!! icon('check') !!}</span>
                    <span data-eqb-label>{{ $in ? __('In paper') : __('Add to paper') }}</span>
                </button>
            </li>
        @endforeach
    </ol>
    <div class="qx-pager">{{ $questions->links() }}</div>
@else
    <div class="eq-empty">
        {!! icon('search') !!}
        <h3>{{ __('No questions match these filters') }}</h3>
        <p>{{ __('Try another subject or clear the filters.') }}</p>
    </div>
@endif
@endsection
