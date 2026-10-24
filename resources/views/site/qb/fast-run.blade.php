@extends('layouts.site')
@section('title', __('Fast practice: :s', ['s' => $subject->label()]))
@push('robots')<meta name="robots" content="noindex">@endpush
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.fast') }}">{{ __('Fast practice') }}</a>{!! icon('chevron-right') !!}<span>{{ $subject->label() }}</span></nav><h1>{{ $subject->label() }}@if ($topic) · {{ $topic }}@endif</h1><p>{{ __('Answered :d of :t', ['d' => num($done), 't' => num($total)]) }} · {{ __('Tap an option for instant feedback.') }}</p></div></section>
<section class="tl-body qb-body"><div class="container" style="max-width:820px">
@forelse ($questions as $i => $q)
<article class="qb-q qb-fast-q" data-fast="{{ route('qb.fast.answer', $q) }}" id="q{{ $q->id }}">
  <div class="qb-q-head"><span class="qb-q-no">{{ num($i + 1) }}</span><div class="qb-q-text"><p>{{ $q->question }}</p>@if ($q->image)<img src="{{ media($q->image) }}" class="qb-q-img" alt="">@endif</div></div>
  <ol class="qb-opts qb-fast-opts">@foreach ($q->options as $oi => $opt)<li><button type="button" class="qb-fast-opt" data-opt="{{ $oi }}" data-correct="{{ $oi === (int) $q->correct_option ? 1 : 0 }}"><b>{{ (is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS)[$oi] ?? ($oi+1) }}.</b> {{ $opt }}</button></li>@endforeach</ol>
  <div class="qb-fast-fb" hidden></div>
</article>
@empty
<div class="ll-soon tp-empty">{!! icon('check-circle') !!}<h3>{{ __('All done here') }}</h3><p><a href="{{ route('qb.fast') }}">{{ __('Practise another subject') }}</a></p></div>
@endforelse
@if ($questions->isNotEmpty())<div class="qb-fast-end"><a href="{{ route('qb.fast') }}" class="tbtn tbtn-ghostdark">{{ __('Choose another subject') }}</a> <a href="{{ route('practice.index') }}" class="tbtn tbtn-red">{{ __('Take a timed mock test') }}</a></div>@endif
</div></section>
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
