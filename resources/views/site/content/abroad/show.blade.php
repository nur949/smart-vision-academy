@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $guide->meta_title ?: $guide->title)
@section('description', $guide->meta_description ?: \Illuminate\Support\Str::limit((string) $guide->summary, 160))
@include('site.content.partials.assets')
@php
    $ld = ['@'.'context' => 'https://schema.org', '@graph' => [
        array_filter(['@type' => 'Article', 'headline' => \Illuminate\Support\Str::limit($guide->title, 110, ''), 'description' => $guide->summary, 'dateModified' => $guide->updated_at?->toIso8601String(), 'mainEntityOfPage' => url()->current(),
            'author' => ['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy')]]),
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('Abroad guide'), 'item' => route('abroad.index')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $guide->country, 'item' => url()->current()],
        ]],
    ]];
    $links = $guide->officialLinks();
@endphp
@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Abroad guide' => route('abroad.index'), $guide->country => null], 'title' => $guide->title, 'text' => $guide->summary])
<section class="page-body"><div class="container detail-layout">
<article class="ct-article">
    @if ($guide->exams)
        <h2 class="ct-sub">{{ __('Exams you will need') }}</h2>
        <ul class="ct-checks">@foreach ($guide->exams as $ex)<li>{!! icon('clipboard-check') !!} <span>{{ $ex }}</span></li>@endforeach</ul>
    @endif

    @if ($guide->requirements)
        <h2 class="ct-sub">{{ __('Basic requirements') }}</h2>
        <ul class="ct-checks">@foreach ($guide->requirements as $r)<li>{!! icon('check') !!} <span>{{ $r }}</span></li>@endforeach</ul>
    @endif

    @if ($guide->steps)
        <h2 class="ct-sub">{{ __('Step by step') }}</h2>
        <ol class="ct-steps">@foreach ($guide->steps as $step)<li><span class="ct-step-n" aria-hidden="true">{{ num($loop->iteration) }}</span><span>{{ $step }}</span></li>@endforeach</ol>
    @endif

    @if ($guide->body)<div class="prose mt-3">{!! $guide->body !!}</div>@endif

    @if ($guide->salary_text)
        <div class="ct-note">{!! icon('wallet') !!}<div><strong>{{ __('Salary') }}</strong><p>{{ $guide->salary_text }}</p></div></div>
    @endif

    <p class="ct-disclaimer muted small">{!! icon('alert') !!} {{ __('Rules, scores and fees change. Confirm on the official websites before you pay or apply.') }}</p>
</article>
<aside>
    @if ($links)
        <div class="ct-box">
            <h2 class="ct-aside-h">{{ __('Official links') }}</h2>
            <ul class="ct-linklist">@foreach ($links as $l)<li><a href="{{ $l['value'] }}" target="_blank" rel="noopener nofollow">{{ $l['label'] }} {!! icon('external') !!}</a></li>@endforeach</ul>
        </div>
    @endif
    @if ($others->isNotEmpty())
        <div class="ct-box">
            <h2 class="ct-aside-h">{{ __('Other countries') }}</h2>
            <ul class="ct-linklist">@foreach ($others as $o)<li><a href="{{ $o->url() }}">{{ $o->country }} {!! icon('chevron-right') !!}</a></li>@endforeach</ul>
        </div>
    @endif
    <a href="{{ route('contact') }}" class="btn btn-outline btn-block mt-2">{{ __('Ask our counsellor') }}</a>
</aside>
</div>
@if ($guide->courses->isNotEmpty())
<div class="container">
    <h2 class="ct-sub">{{ __('Prepare with us') }}</h2>
    <div class="course-grid">@foreach ($guide->courses as $course)@include('site.partials.course-card', ['course' => $course])@endforeach</div>
</div>
@endif
</section>
@endsection
