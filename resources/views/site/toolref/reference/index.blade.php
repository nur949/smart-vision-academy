@extends('site.toolref.layout')
@php
    $title = 'Reference charts';
    $text = 'Lab values, vital signs, drugs, abbreviations and schedules nurses look up every day, kept in one place.';
    $isIndex = true;
    $ld = ['@type' => 'CollectionPage'];
@endphp
@section('tool')
<p class="tr-lede">{{ __('Charts are checked and updated by Academy teachers. Use them to revise and to understand the ward, then follow your hospital protocol and the prescriber.') }}</p>
<ul class="tr-index">
@foreach ($pages as $slug => [$label, $desc, $ic])
    <li><a href="{{ route('tools.reference.show', $slug) }}">
        <span class="tr-ic">{!! icon($ic) !!}</span>
        <span class="tr-index-t"><strong>{{ __($label) }}</strong><small>{{ __($desc) }}</small></span>
        {!! icon('chevron-right', 'icon tr-go') !!}
    </a></li>
@endforeach
</ul>
<p class="tr-cross">{!! icon('clipboard') !!} <span>{{ __('Need a care plan, SBAR or handover sheet?') }}</span> <a href="{{ route('tools.clinical') }}">{{ __('Clinical practice templates') }}</a></p>
@endsection
