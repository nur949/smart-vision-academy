@extends('layouts.site')
@section('body_class', 'pg-info')
@php
    $area = $branch->label();
    $heading = __('Nursing coaching in :area', ['area' => $area]);
    $map = $branch->mapEmbedSrc();
    $ld = array_filter([
        '@'.'context' => 'https://schema.org',
        '@type' => ['EducationalOrganization', 'LocalBusiness'],
        '@id' => url()->current().'#branch',
        'name' => setting('site_name', 'Smart Vision Academy').' - '.$branch->name,
        'url' => url()->current(),
        'telephone' => $branch->phone,
        'email' => $branch->email,
        'image' => logo_url(),
        'openingHours' => $branch->hours,
        'address' => $branch->address ? ['@type' => 'PostalAddress', 'streetAddress' => $branch->address, 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD'] : null,
        'geo' => $branch->latitude && $branch->longitude ? ['@type' => 'GeoCoordinates', 'latitude' => $branch->latitude, 'longitude' => $branch->longitude] : null,
        'hasMap' => $branch->map_url,
        'parentOrganization' => ['@type' => 'EducationalOrganization', 'name' => setting('site_name', 'Smart Vision Academy'), 'url' => url('/')],
    ]);
@endphp
@section('title', $heading)
@section('description', __('Offline and hybrid nursing, midwifery and job exam coaching at our :area branch. Address, phone, map and courses.', ['area' => $area]))
@include('site.content.partials.assets')
@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Branches' => route('branch.index'), $area => null], 'title' => $heading, 'text' => $branch->intro ?: __('Classes, admission help and books at our :area campus.', ['area' => $area])])
<section class="page-body"><div class="container">
    <div class="ct-branch-top">
        <div class="ct-box ct-contact">
            <h2 class="ct-aside-h">{{ __('Visit or call') }}</h2>
            <ul>
                @if ($branch->address)<li>{!! icon('map-pin') !!} <span>{{ $branch->address }}</span></li>@endif
                @if ($branch->phone)<li>{!! icon('phone') !!} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch->phone) }}">{{ $branch->phone }}</a></li>@endif
                @if ($branch->email)<li>{!! icon('mail') !!} <a href="mailto:{{ $branch->email }}">{{ $branch->email }}</a></li>@endif
                @if ($branch->hours)<li>{!! icon('clock') !!} <span>{{ $branch->hours }}</span></li>@endif
            </ul>
            <div class="ct-event-act">
                @if ($branch->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $branch->phone) }}" class="btn btn-primary btn-sm">{!! icon('phone') !!} {{ __('Call') }}</a>@endif
                @if ($branch->map_url)<a href="{{ $branch->map_url }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">{!! icon('map-pin') !!} {{ __('Directions') }}</a>@endif
                <a href="{{ route('contact') }}" class="btn btn-outline btn-sm">{!! icon('message') !!} {{ __('Send a message') }}</a>
            </div>
        </div>
        @if ($map)
            <div class="ct-map"><iframe src="{{ $map }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Map of the :area branch', ['area' => $area]) }}"></iframe></div>
        @endif
    </div>

    <h2 class="ct-sub">{{ __('Courses at this branch') }}</h2>
    @if ($courses->isNotEmpty())
        <div class="course-grid">@foreach ($courses as $course)@include('site.partials.course-card', ['course' => $course])@endforeach</div>
    @else
        <div class="empty">{!! icon('graduation') !!}<h3>{{ __('Call the branch for the current batch schedule') }}</h3><a href="{{ route('courses.index') }}" class="btn btn-outline btn-sm">{{ __('See online courses') }}</a></div>
    @endif

    @if ($others->isNotEmpty())
        <h2 class="ct-sub">{{ __('Other branches') }}</h2>
        <div class="ct-chips ct-chips-lg">@foreach ($others as $o)<a href="{{ $o->url() }}">{!! icon('map-pin') !!} {{ $o->label() }}</a>@endforeach</div>
    @endif
</div></section>
@endsection
