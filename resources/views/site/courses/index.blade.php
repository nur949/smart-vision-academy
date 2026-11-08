@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', $category ? $category->label() : __('All courses'))
@section('description', __('Nursing admission, licensing, recruitment and academic courses with live classes, lecture sheets and model tests.'))

@section('content')
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> {!! icon('chevron-right') !!} <span>{{ __('All courses') }}</span></nav>
        <h1>{{ $category ? $category->label() : __('All courses') }}</h1>
        <p>{{ $category?->description ?: __('Choose a course for your exam. Every course has live classes, recordings, lecture sheets and tests.') }}</p>
    </div>
</section>
@unless ($category)@include('site.partials.brand-banner', ['key' => 'coaching_banner', 'alt' => 'Smart Vision Nursing Coaching'])@endunless

<section class="tl-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips" aria-label="{{ __('Course categories') }}">
            <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}" class="{{ ! $category ? 'active' : '' }}">{{ __('All') }} <b>{{ num($allCount) }}</b></a>
            @foreach ($groups as $g)
                @continue($g->courses_count === 0)
                <a href="{{ request()->fullUrlWithQuery(['category' => $g->slug, 'page' => null]) }}" class="{{ $category?->id === $g->id ? 'active' : '' }}">{{ $g->label() }} <b>{{ num($g->courses_count) }}</b></a>
            @endforeach
        </nav>

        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                {!! icon('search') !!}
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search courses...') }}" aria-label="{{ __('Search courses...') }}" autocomplete="off" data-live>
            </form>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['mode', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <select name="mode" class="select" data-autosubmit aria-label="{{ __('Delivery mode') }}">
                    <option value="">{{ __('Online & offline') }}</option>
                    <option value="online" @selected(request('mode') === 'online')>{{ __('Online') }}</option>
                    <option value="offline" @selected(request('mode') === 'offline')>{{ __('Offline') }}</option>
                </select>
            </form>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['price', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <select name="price" class="select" data-autosubmit aria-label="{{ __('Price') }}">
                    <option value="">{{ __('Free & paid') }}</option>
                    <option value="free" @selected(request('price') === 'free')>{{ __('Free') }}</option>
                    <option value="paid" @selected(request('price') === 'paid')>{{ __('Paid') }}</option>
                </select>
            </form>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['level', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <select name="level" class="select" data-autosubmit aria-label="{{ __('Level') }}">
                    <option value="">{{ __('All levels') }}</option>
                    @foreach (\App\Models\Course::LEVELS as $k => $l)<option value="{{ $k }}" @selected(request('level') === $k)>{{ __($l) }}</option>@endforeach
                </select>
            </form>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['duration', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <select name="duration" class="select" data-autosubmit aria-label="{{ __('Duration') }}">
                    <option value="">{{ __('Any duration') }}</option>
                    @foreach (\App\Models\Course::DURATIONS as $k => $d)<option value="{{ $k }}" @selected(request('duration') === $k)>{{ __($d[0]) }}</option>@endforeach
                </select>
            </form>
            <span class="tl-count">{{ __(':count courses', ['count' => num($courses->total())]) }}</span>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['sort', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                <select name="sort" class="select" data-autosubmit aria-label="{{ __('Sort') }}">
                    <option value="">{{ __('Recommended') }}</option>
                    <option value="newest" @selected(request('sort') === 'newest')>{{ __('Newest') }}</option>
                    <option value="price_low" @selected(request('sort') === 'price_low')>{{ __('Price: low to high') }}</option>
                    <option value="price_high" @selected(request('sort') === 'price_high')>{{ __('Price: high to low') }}</option>
                </select>
            </form>
        </div>

        @if ($courses->count())
            <div class="tl-grid">
                @foreach ($courses as $course)@include('site.partials.course-card', ['course' => $course])@endforeach
            </div>
            {{ $courses->links() }}
        @else
            <div class="empty">{!! icon('search') !!}<h3>{{ __('No courses here yet') }}</h3><p>{{ __('New batches are added regularly.') }} <a href="{{ route('courses.index') }}">{{ __('See all courses') }}</a></p></div>
        @endif
    </div>
</section>
@endsection
