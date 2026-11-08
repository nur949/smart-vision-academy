@extends('layouts.qb')
@section('title', $topic ? $topic.' | '.$subject->label() : $subject->label())
@section('description', __(':name questions by topic, with every exam a repeated question appeared in.', ['name' => $subject->label()]))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'subjects'])

@if ($strip->count() > 1)
    <nav class="qx-strip" aria-label="{{ __('Subjects') }}">
        @foreach ($strip as $s)<a href="{{ route('qb.subject', $s->id) }}" class="{{ $s->id === $subject->id ? 'active' : '' }}" @if ($s->id === $subject->id) aria-current="page" @endif>{{ $s->label() }}</a>@endforeach
    </nav>
@endif

<div class="qx-paper">
    <div class="qx-paper-main">
        <header class="qx-shead">
            <h1>{{ $subject->label() }}@if ($topic)<small>{{ $topic }}</small>@endif</h1>
            <div class="qx-shead-chips">
                @if ($type === 'mcq' && $questions->total())<a href="{{ route('qb.fast.run', array_filter(['subject' => $subject->id, 'topic' => $topic])) }}" class="qx-chip-go">{!! icon('play') !!} {{ __('Practice') }}</a>@endif
                @if ($type === 'mcq')@includeWhen(view()->exists('site.challenge.partials.button') && Route::has('challenge.create'), 'site.challenge.partials.button', ['subject' => $subject, 'topic' => $topic, 'class' => 'qx-chip-go', 'label' => __('Challenge')])@endif
                <span>MCQ {{ num($typeCounts['mcq'] ?? 0) }}</span>
                <span>{{ __('Written') }} {{ num($typeCounts['written'] ?? 0) }}</span>
                @if ($topics->isNotEmpty())<span>{{ __('Topics') }} {{ num($topics->count()) }}</span>@endif
            </div>
            @if (($typeCounts['mcq'] ?? 0) && ($typeCounts['written'] ?? 0))
                <nav class="qx-pills qx-center" aria-label="{{ __('Question type') }}">
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'mcq', 'topic' => null, 'page' => null]) }}" class="{{ $type === 'mcq' ? 'active' : '' }}">MCQ <b>{{ num($typeCounts['mcq']) }}</b></a>
                    <a href="{{ request()->fullUrlWithQuery(['type' => 'written', 'topic' => null, 'page' => null]) }}" class="{{ $type === 'written' ? 'active' : '' }}">{{ __('Written') }} <b>{{ num($typeCounts['written']) }}</b></a>
                </nav>
            @endif
            @if ($topic)<a href="{{ request()->fullUrlWithQuery(['topic' => null, 'page' => null]) }}" class="qx-clear">{!! icon('x') !!} {{ __('All topics') }}</a>@endif
        </header>

        @if ($dated)
            <form method="GET" class="qx-dated">
                @foreach (request()->only(['type', 'topic']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <nav class="qx-pills" aria-label="{{ __('Information date') }}">
                    <a href="{{ request()->fullUrlWithQuery(['recent' => null, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ ! $recent && ! $from && ! $to ? 'active' : '' }}">{{ __('All dates') }}</a>
                    <a href="{{ request()->fullUrlWithQuery(['recent' => 6, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ $recent === 6 ? 'active' : '' }}">{{ __('Last 6 months') }}</a>
                    <a href="{{ request()->fullUrlWithQuery(['recent' => 12, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ $recent === 12 ? 'active' : '' }}">{{ __('Last 12 months') }}</a>
                </nav>
                <label><span>{{ __('From') }}</span><input type="date" name="from" class="qx-select" value="{{ $recent ? '' : $from }}"></label>
                <label><span>{{ __('To') }}</span><input type="date" name="to" class="qx-select" value="{{ $to }}"></label>
                <button type="submit" class="btn btn-outline">{{ __('Apply') }}</button>
            </form>
        @endif

        @if ($prevTopic !== null || $nextTopic !== null)
            @include('site.qb.partials.topic-nav')
        @endif

        @if ($questions->total())
            <div class="qx-ptools qb-readbar" data-qb-read data-answers-url="{{ route('qb.answers') }}">
                <div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button>@auth<button type="button" data-filter="read">{{ __('Read') }}</button><button type="button" data-filter="unread">{{ __('Unread') }}</button>@endauth</div>
                <div class="qx-ptools-r">
                    @if ($type === 'mcq')<a href="{{ route('practice.index') }}" class="qx-count-chip qx-chip-go">{!! icon('timer') !!} {{ __('Mock Test') }}</a>@endif
                    <label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label>
                </div>
            </div>
            @foreach ($questions as $question)@include('site.qb.partials.question', ['question' => $question, 'number' => $questions->firstItem() + $loop->index])@endforeach
            <div class="qx-pager">{{ $questions->links() }}</div>
            @if ($prevTopic !== null || $nextTopic !== null)@include('site.qb.partials.topic-nav')@endif
        @else
            <div class="qx-empty">{!! icon('book-open') !!}<p>{{ __('No questions match') }}</p><a href="{{ route('qb.subject', $subject->id) }}" class="btn btn-outline">{{ __('See every question in this subject') }}</a></div>
        @endif
    </div>

    <aside class="qx-paper-side">
        @include('site.qb.partials.question-filter', ['defaultSort' => __('Topic order'), 'shortcuts' => [
            ['set' => ['only' => 'repeated', 'sort' => 'repeated'], 'label' => __('Asked in 2 or more exams'), 'icon' => 'history', 'on' => $onlyRepeated],
        ]])
        @if ($chapters->isNotEmpty())
            <section class="qx-sidecard qx-topics" x-data="qxListFilter">
                <h2>{{ $subject->label() }}</h2>
                <input type="search" class="qx-fsearch" x-model="q" @input="apply" placeholder="{{ __('Search topic') }}" aria-label="{{ __('Search topic') }}">
                @foreach ($chapters as $chapter)
                    @if ($chapter['title'] === null)
                        @include('site.qb.partials.topic-rows', ['topics' => $chapter['topics']])
                    @else
                        <details class="qx-chap" @if ($topic === null ? $loop->first : $chapter['topics']->has($topic)) open @endif>
                            <summary>{!! icon('chevron-right') !!}<span>{{ $chapter['title'] }}</span><em>{{ num($chapter['total']) }}</em></summary>
                            @include('site.qb.partials.topic-rows', ['topics' => $chapter['topics']])
                        </details>
                    @endif
                @endforeach
            </section>
        @endif
    </aside>
</div>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
