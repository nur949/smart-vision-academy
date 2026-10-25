@extends('layouts.site')
@section('title', __('My bookmarks'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Bookmarks') }}</span></nav><h1>{{ __('My bookmarks') }}</h1></div></section>
<section class="tl-body qb-body"><div class="container" style="max-width:820px">
<div class="qb-readbar" data-qb-read data-answers-url="{{ route('qb.answers') }}"><div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button></div><label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label></div>
@forelse ($questions as $question)@include('site.qb.partials.question', ['question' => $question])@empty<div class="ll-soon tp-empty">{!! icon('star') !!}<h3>{{ __('No bookmarks yet') }}</h3><p>{{ __('Tap the star on any question to save it here.') }}</p></div>@endforelse
</div></section>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
