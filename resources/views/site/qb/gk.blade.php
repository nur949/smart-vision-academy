@extends('layouts.student')
@section('title', __('GK & Affairs'))
@section('description', __('Bangladesh and international general knowledge and current affairs questions for nursing exams, newest first.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.assets')
@include('site.qb.partials.pro-strip')
<div class="qx-gk">
    <div class="qx-gk-head">
        <div><h1>{{ __('GK & Affairs') }}</h1><p>{{ __('Bangladesh and international affairs') }}</p></div>
        @if (Route::has('gk.index'))<a href="{{ route('gk.index') }}" class="btn btn-outline">{!! icon('file-text') !!} {{ __('Daily GK articles') }}</a>@endif
    </div>

    @if ($practiceSubject)
        <a href="{{ route('qb.fast.run', ['subject' => $practiceSubject]) }}" class="qx-gk-practice">
            <span class="qx-gk-ic">{!! icon('play') !!}</span>
            <span><strong>{{ __('Practice') }}</strong><small>{{ __('Quick GK practice') }}</small></span>
            {!! icon('chevron-right') !!}
        </a>
    @endif

    <div>
        <form method="GET" action="{{ route('qb.gk') }}" class="qx-gk-filter" x-data="qxAutoSubmit" @change="submit">
            <label class="qx-tools-q">{!! icon('search') !!}<input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search questions...') }}" aria-label="{{ __('Search questions') }}"></label>
            <div class="qx-gk-selects">
                <select name="topic" class="qx-select" aria-label="{{ __('Topic') }}"><option value="">{{ __('All topics') }}</option>@foreach ($topics as $t)<option value="{{ $t }}" @selected($topic === $t)>{{ $t }}</option>@endforeach</select>
                <select name="type" class="qx-select" aria-label="{{ __('Question type') }}"><option value="">{{ __('All types') }}</option><option value="mcq" @selected($type === 'mcq')>MCQ</option><option value="written" @selected($type === 'written')>{{ __('Written') }}</option></select>
                <select name="recent" class="qx-select" aria-label="{{ __('Date') }}"><option value="">{{ __('All dates') }}</option><option value="1" @selected($recent === 1)>{{ __('Last month') }}</option><option value="6" @selected($recent === 6)>{{ __('Last 6 months') }}</option><option value="12" @selected($recent === 12)>{{ __('Last 12 months') }}</option></select>
            </div>
        </form>

        @if ($questions->total())
            <div class="qx-ptools qb-readbar" data-qb-read data-answers-url="{{ route('qb.answers') }}">
                <div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button>@auth<button type="button" data-filter="read">{{ __('Read') }}</button><button type="button" data-filter="unread">{{ __('Unread') }}</button>@endauth</div>
                <label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label>
            </div>
            @foreach ($questions as $question)@include('site.qb.partials.question', ['question' => $question, 'number' => $questions->firstItem() + $loop->index])@endforeach
            <div class="qx-pager">{{ $questions->links() }}</div>
        @else
            <div class="qx-empty">{!! icon('search') !!}<p>{{ __('No questions match') }}</p><a href="{{ route('qb.gk') }}" class="btn btn-outline">{{ __('Clear filters') }}</a></div>
        @endif
    </div>
</div>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
