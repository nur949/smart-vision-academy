@extends('layouts.site')
@section('body_class', 'pg-info tr-page')
@section('title', __($title))
@section('description', __($text ?? ''))
@php
    $sectionRoute = ($section ?? 'reference') === 'clinical' ? 'tools.clinical' : 'tools.reference';
    $sectionLabel = ($section ?? 'reference') === 'clinical' ? 'Clinical practice templates' : 'Reference charts';
    $trail = Route::has('tools.index') ? ['Study tools' => route('tools.index')] : [];
    if (empty($isIndex)) {
        $trail[$sectionLabel] = route($sectionRoute);
    }
    $trail += $midCrumbs ?? [];
    $trail[$title] = null;
    $ld = ($ld ?? []) + [
        '@'.'context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => __($title),
        'description' => __($text ?? ''),
        'url' => url()->current(),
        'inLanguage' => app()->getLocale(),
        'audience' => ['@type' => 'EducationalAudience', 'educationalRole' => 'student'],
        'isPartOf' => ['@type' => 'WebSite', 'name' => setting('site_name', 'Smart Vision Academy'), 'url' => url('/')],
    ];
@endphp
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-toolref.css') }}?v={{ filemtime(public_path('assets/site/mod-toolref.css')) }}">
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@push('alpine')
<script src="{{ asset('assets/site/mod-toolref.js') }}?v={{ filemtime(public_path('assets/site/mod-toolref.js')) }}" defer></script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => $trail, 'title' => $title, 'text' => $text ?? null])
<section class="page-body tr-body"><div class="container">
@if (! empty($studyNote))@include('site.toolref.partials.note')@endif
@yield('tool')
</div></section>
@endsection
