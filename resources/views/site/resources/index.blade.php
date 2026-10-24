@extends('layouts.site')
@section('title', __('Free resources'))
@section('description', __(setting('resources_text', 'Free nursing PDFs, sample chapters, syllabus, routines, video classes, guidelines and model tests.')))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Free resources' => null], 'kicker' => 'Free resources', 'title' => setting('resources_title', 'Study material, *free for everyone*'), 'text' => setting('resources_text', 'PDFs, sample chapters, syllabus, routines, recorded classes, guidelines and book supplements.')])

<section class="page-body res-page" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <div class="list-toolbar">
            <div class="chips">
                <a href="{{ request()->fullUrlWithQuery(['type' => null, 'page' => null]) }}" class="chip {{ request('type') ? '' : 'active' }}">{{ __('All') }}</a>
                @foreach ($types as $k => $l)<a href="{{ request()->fullUrlWithQuery(['type' => $k, 'page' => null]) }}" class="chip {{ request('type') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
            </div>
            <div class="chips">
                <a href="{{ request()->fullUrlWithQuery(['purpose' => null, 'page' => null]) }}" class="chip {{ request('purpose') ? '' : 'active' }}">{{ __('Any purpose') }}</a>
                @foreach (\App\Models\Taxonomy::PURPOSES as $k => $l)<a href="{{ request()->fullUrlWithQuery(['purpose' => $k, 'page' => null]) }}" class="chip {{ request('purpose') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
            </div>
            <form method="GET" class="search-inline" style="max-width:340px">
                @if (request('purpose'))<input type="hidden" name="purpose" value="{{ request('purpose') }}">@endif
                @if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
                <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="{{ __('Search resources') }}">
                <button class="btn btn-dark">{!! icon('search') !!}</button>
            </form>
        </div>
        @if ($resources->count())
            <div class="res-grid" data-reveal-stagger>@foreach ($resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
            {{ $resources->links() }}
        @else
            <div class="empty">{!! icon('file-text') !!}<h3>{{ __('Nothing here yet') }}</h3><p>{{ __('New resources are added regularly.') }}</p></div>
        @endif
    </div>
</section>
@endsection
