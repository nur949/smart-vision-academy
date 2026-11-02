@extends('site.toolref.layout')
@php
    $title = 'Clinical practice templates';
    $text = 'Care plans, SBAR, handover, MAR and discharge sheets you can fill on screen or print for the ward.';
    $section = 'clinical';
    $isIndex = true;
    $ld = ['@type' => 'CollectionPage'];
@endphp
@section('tool')
<p class="tr-lede">{{ __('Every template prints on plain white paper. Practise with them during clinical placement and in OSCE preparation. Never write a real patient\'s name on a practice sheet you take home.') }}</p>
<ul class="tr-index">
@foreach ($pages as $slug => [$label, $desc, $ic])
    <li><a href="{{ route('tools.clinical.show', $slug) }}">
        <span class="tr-ic">{!! icon($ic) !!}</span>
        <span class="tr-index-t"><strong>{{ __($label) }}</strong><small>{{ __($desc) }}</small></span>
        {!! icon('chevron-right', 'icon tr-go') !!}
    </a></li>
@endforeach
</ul>
@auth
<p class="tr-cross">{!! icon('user') !!} <span>{{ __('Your saved work:') }}</span> <a href="{{ route('student.careplans.index') }}">{{ __('My care plans') }}</a> <a href="{{ route('student.diary.index') }}">{{ __('My rotation diary') }}</a></p>
@endauth
<p class="tr-cross">{!! icon('book-open') !!} <span>{{ __('Looking up a lab value or drug?') }}</span> <a href="{{ route('tools.reference') }}">{{ __('Reference charts') }}</a></p>
@endsection
