@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
<p class="tr-lede">{{ __('Short leaflets in simple Bangla for patients and families. Open one and print it to hand out on the ward or in the community.') }}</p>
@if ($leaflets->isEmpty())
    @include('site.toolref.partials.empty')
@else
<ul class="tr-index">
@foreach ($leaflets as $l)
    <li><a href="{{ $l->url() }}">
        <span class="tr-ic">{!! icon('file-text') !!}</span>
        <span class="tr-index-t"><strong lang="bn">{{ $l->title }}</strong><small>@if ($l->title_en && ! is_bn()){{ $l->title_en }} · @endif<span lang="bn">{{ $l->summary }}</span></small></span>
        {!! icon('chevron-right', 'icon tr-go') !!}
    </a></li>
@endforeach
</ul>
@endif
@endsection
