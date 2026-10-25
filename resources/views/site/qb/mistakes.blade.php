@extends('layouts.site')
@section('title', __('Wrong questions'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Wrong questions') }}</span></nav><h1>{{ __('Wrong-question revision') }}</h1><p>{{ __('Questions you got wrong in fast practice, mock tests and exams. Answer one right later and it leaves this list.') }}</p>@if ($questions->isNotEmpty())<a href="{{ route('qb.fast.run', ['mode' => 'mistakes']) }}" class="tbtn tbtn-red qb-again">{!! icon('refresh') !!} {{ __('Practise these again') }}</a>@endif</div></section>
<section class="tl-body qb-body"><div class="container" style="max-width:820px">
<div class="qb-readbar" data-qb-read data-answers-url="{{ route('qb.answers') }}"><div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button></div><label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label></div>
@forelse ($questions as $question)@include('site.qb.partials.question', ['question' => $question])@empty<div class="ll-soon tp-empty">{!! icon('check-circle') !!}<h3>{{ __('No wrong questions') }}</h3><p>{{ __('Practise some questions first; the ones you miss will appear here.') }}</p></div>@endforelse
</div></section>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
