@extends('layouts.site')
@section('title', $topic ? $topic.' | '.$subject->label() : $subject->label())
@section('content')
<section class="pub-banner qb-banner">
    <div class="container">
        <nav class="tl-crumbs light" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('qb.subjects') }}">{{ __('Subjects') }}</a>{!! icon('chevron-right') !!}@if ($topic)<a href="{{ route('qb.subject', ['id' => $subject->id, 'type' => $type]) }}">{{ $subject->label() }}</a>{!! icon('chevron-right') !!}<span>{{ $topic }}</span>@else<span>{{ $subject->label() }}</span>@endif</nav>
        <h1>{{ $topic ?: $subject->label() }}</h1>
        <p>{{ num($typeCounts['mcq'] ?? 0) }} {{ __('MCQ') }} · {{ num($typeCounts['written'] ?? 0) }} {{ __('written') }}</p>
    </div>
</section>
<section class="tl-body qb-body">
    <div class="container qb-paper-grid">
        <div class="qb-paper-main">
            <div class="qb-subj-bar">
                @if (($typeCounts['mcq'] ?? 0) && ($typeCounts['written'] ?? 0))
                    <nav class="qb-seg" aria-label="{{ __('Question type') }}">
                        <a href="{{ request()->fullUrlWithQuery(['type' => 'mcq', 'topic' => null, 'page' => null]) }}" class="{{ $type === 'mcq' ? 'is-on' : '' }}" @if ($type === 'mcq') aria-current="true" @endif>{{ __('MCQ') }} <b>{{ num($typeCounts['mcq']) }}</b></a>
                        <a href="{{ request()->fullUrlWithQuery(['type' => 'written', 'topic' => null, 'page' => null]) }}" class="{{ $type === 'written' ? 'is-on' : '' }}" @if ($type === 'written') aria-current="true" @endif>{{ __('Written') }} <b>{{ num($typeCounts['written']) }}</b></a>
                    </nav>
                @endif
                @if ($type === 'mcq' && $questions->total())
                    <a href="{{ route('qb.fast.run', array_filter(['subject' => $subject->id, 'topic' => $topic])) }}" class="tbtn tbtn-red tbtn-sm">{!! icon('timer') !!} {{ $topic ? __('Practice this topic') : __('Practice this subject') }}</a>
                @endif
                @if ($topic)<a href="{{ request()->fullUrlWithQuery(['topic' => null, 'page' => null]) }}" class="tp-clear">{{ __('All topics') }}</a>@endif
            </div>

            @if ($dated)
                <form method="GET" class="qb-datebar">
                    @foreach (request()->only(['type', 'topic']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                    <nav class="qb-seg" aria-label="{{ __('Information date') }}">
                        <a href="{{ request()->fullUrlWithQuery(['recent' => null, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ ! $recent && ! $from && ! $to ? 'is-on' : '' }}">{{ __('All dates') }}</a>
                        <a href="{{ request()->fullUrlWithQuery(['recent' => 6, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ $recent === 6 ? 'is-on' : '' }}">{{ __('Last 6 months') }}</a>
                        <a href="{{ request()->fullUrlWithQuery(['recent' => 12, 'from' => null, 'to' => null, 'page' => null]) }}" class="{{ $recent === 12 ? 'is-on' : '' }}">{{ __('Last 12 months') }}</a>
                    </nav>
                    <label>{{ __('From') }}<input type="date" name="from" class="input" value="{{ $recent ? '' : $from }}"></label>
                    <label>{{ __('To') }}<input type="date" name="to" class="input" value="{{ $to }}"></label>
                    <button type="submit" class="tbtn tbtn-ghostdark tbtn-sm">{{ __('Apply') }}</button>
                </form>
            @endif

            @if ($questions->total())
                <div class="qb-readbar" data-qb-read data-answers-url="{{ route('qb.answers') }}"><div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button>@auth<button type="button" data-filter="unread">{{ __('Unread') }}</button><button type="button" data-filter="read">{{ __('Read') }}</button>@endauth</div><label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label></div>
                @foreach ($questions as $question)@include('site.qb.partials.question', ['question' => $question])@endforeach
                {{ $questions->links() }}
            @else
                <div class="ll-soon tp-empty">{!! icon('book-open') !!}<h3>{{ __('No questions match') }}</h3><p><a href="{{ route('qb.subject', $subject->id) }}">{{ __('See every question in this subject') }}</a></p></div>
            @endif
        </div>
        <aside class="qb-paper-side">
            @if ($topics->isNotEmpty())
                <div class="qb-side-card">
                    <h3>{{ __('Topics') }}</h3>
                    @foreach ($topics as $t => $n)
                        <div class="qb-topic-row">
                            <a href="{{ request()->fullUrlWithQuery(['topic' => $t, 'page' => null]) }}" class="{{ $topic === $t ? 'is-on' : '' }}" @if ($topic === $t) aria-current="true" @endif>{{ $t }}</a>
                            <span class="qb-topic-n">{{ num($n) }}</span>
                            @if ($type === 'mcq')<a href="{{ route('qb.fast.run', ['subject' => $subject->id, 'topic' => $t]) }}" class="qb-topic-go" aria-label="{{ __('Practice :topic', ['topic' => $t]) }}">{{ __('Practice') }}</a>@endif
                        </div>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
