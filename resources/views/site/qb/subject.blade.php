@extends('layouts.site')
@section('title', $subject->label())
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('qb.subjects') }}">{{ __('Subjects') }}</a>{!! icon('chevron-right') !!}<span>{{ $subject->label() }}</span></nav><h1>{{ $subject->label() }}</h1></div></section>
<section class="tl-body qb-body"><div class="container qb-paper-grid"><div class="qb-paper-main">
<div class="qb-readbar" data-qb-read><div class="qb-tabs"><button type="button" class="active" data-filter="all">{{ __('All') }}</button>@auth<button type="button" data-filter="unread">{{ __('Unread') }}</button><button type="button" data-filter="read">{{ __('Read') }}</button>@endauth</div><label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label></div>
@foreach ($questions as $question)@include('site.qb.partials.question', ['question' => $question])@endforeach
{{ $questions->links() }}
</div>
<aside class="qb-paper-side">@if ($topics->isNotEmpty())<div class="qb-side-card"><h3>{{ __('Topics') }}</h3>@foreach ($topics as $t)<div class="qb-topic">{{ $t }}</div>@endforeach</div>@endif</aside>
</div></section>
@include('site.qb.partials.report-modal')
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
