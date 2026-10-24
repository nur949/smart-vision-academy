@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $archive ? __('Notice archive') : __('Notices'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Notices' => null], 'kicker' => 'Notice board', 'title' => setting('notices_title', $archive ? 'Notice *archive*' : 'Latest *notices*'), 'text' => setting('notices_text', 'Course, class, exam, result, book, job, licensing, higher education, training and scholarship notices.')])

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container container-sm" style="max-width:960px">
        <div class="list-toolbar">
            <div class="chips blog-bar">
                <a href="{{ route('notices.index') }}" class="chip {{ ! $archive && ! request('category') ? 'active' : '' }}">{{ __('Current') }}</a>
                @foreach (\App\Models\Taxonomy::NOTICE_CATEGORIES as $k => $l)<a href="{{ request()->fullUrlWithQuery(['category' => $k, 'page' => null]) }}" class="chip {{ request('category') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
                <a href="{{ route('notices.index', ['view' => 'archive']) }}" class="chip {{ $archive ? 'active' : '' }}">{!! icon('history') !!} {{ __('Archive') }}</a>
            </div>
        </div>
        <form method="GET" class="search-inline mb-3" style="max-width:100%">
            @foreach (request()->except(['q', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
            <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Search notices') }}">
            <button class="btn btn-dark">{!! icon('search') !!}</button>
        </form>
        <div class="notice-list">
            @forelse ($notices as $n)@include('site.partials.notice-row', ['notice' => $n])@empty<div class="empty">{!! icon('bell') !!}<h3>{{ __('No notices') }}</h3></div>@endforelse
        </div>
        {{ $notices->links() }}
    </div>
</section>
@endsection
