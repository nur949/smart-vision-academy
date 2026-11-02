@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Our branches in Dhaka'))
@section('description', __('Visit a Smart Vision Academy branch for offline nursing coaching, admission help and books.'))
@include('site.content.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Branches' => null], 'title' => 'Our branches', 'text' => 'Offline classes, admission help and books at a campus near you.'])
<section class="page-body"><div class="container">
    <div class="ct-branches">
        @forelse ($branches as $b)
            <a href="{{ $b->url() }}" class="ct-branch">
                <strong>{{ $b->label() }}</strong>
                @if ($b->address)<span>{!! icon('map-pin') !!} {{ $b->address }}</span>@endif
                @if ($b->phone)<span>{!! icon('phone') !!} {{ $b->phone }}</span>@endif
                @if ($b->hours)<span>{!! icon('clock') !!} {{ $b->hours }}</span>@endif
                <span class="ct-more">{{ __('Branch details') }} {!! icon('arrow-right') !!}</span>
            </a>
        @empty
            <div class="empty">{!! icon('map-pin') !!}<h3>{{ __('No branches listed yet') }}</h3></div>
        @endforelse
    </div>
</div></section>
@endsection
