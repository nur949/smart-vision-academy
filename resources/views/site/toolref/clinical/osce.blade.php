@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
<p class="tr-lede">{{ __('Open a skill, practise it with a friend watching, and tick each step you did correctly. Your score shows which steps need more practice.') }}</p>
@if ($checklists->isEmpty())
    @include('site.toolref.partials.empty')
@else
<ul class="tr-index">
@foreach ($checklists as $c)
    <li><a href="{{ $c->url() }}">
        <span class="tr-ic">{!! icon('clipboard-check') !!}</span>
        <span class="tr-index-t"><strong>{{ $c->title }}</strong><small>@if ($c->category){{ $c->category }} · @endif{{ __(':n steps', ['n' => num(count((array) $c->steps))]) }}</small></span>
        {!! icon('chevron-right', 'icon tr-go') !!}
    </a></li>
@endforeach
</ul>
@endif
@endsection
