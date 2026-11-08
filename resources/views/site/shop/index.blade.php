@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', $category ? $category->label() : __('Publications'))
@section('description', __('Smart Vision Publications: nursing admission, job, academic, licensing and career books with delivery across Bangladesh. Pay by bKash or cash on delivery.'))

@php
    $sorts = ['' => __('Recommended'), 'popular' => __('Best selling'), 'newest' => __('Newest'), 'price_low' => __('Price: low to high'), 'price_high' => __('Price: high to low')];
    $activeMain = $category && $category->parent_id === null ? $category : ($category?->parent);
    $subs = $activeMain?->children ?? collect();
@endphp

@section('content')
<section class="pub-banner">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}@if ($category)<a href="{{ route('books.index') }}">{{ __('Publications') }}</a>{!! icon('chevron-right') !!}<span>{{ $category->label() }}</span>@else<span>{{ __('Publications') }}</span>@endif</nav>
        <div class="pub-head">
            @if (setting('publications_logo'))<img src="{{ media(setting('publications_logo')) }}" alt="Smart Vision Publication" class="pub-mark" width="120" height="90">@endif
            <div>
                <h1>{{ __('Smart Vision Publications') }}</h1>
                <p>{{ __('Nursing and midwifery books. Browse by your goal.') }}</p>
            </div>
        </div>
    </div>
</section>
@unless ($category)@include('site.partials.brand-banner', ['key' => 'publications_banner', 'alt' => 'Smart Vision Prokashoni', 'height' => 544])@endunless

<section class="tl-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips" aria-label="{{ __('Book categories') }}">
            <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}" class="{{ ! $category ? 'active' : '' }}">{{ __('All books') }} <b>{{ num($allCount) }}</b></a>
            @foreach ($groups as $g)
                <a href="{{ request()->fullUrlWithQuery(['category' => $g->slug, 'page' => null]) }}" class="{{ $activeMain?->id === $g->id ? 'active' : '' }}">{{ $g->label() }}</a>
            @endforeach
        </nav>

        @if ($subs->isNotEmpty())
            <nav class="tl-chips tl-subchips" aria-label="{{ __('Subcategories') }}">
                <a href="{{ request()->fullUrlWithQuery(['category' => $activeMain->slug, 'page' => null]) }}" class="{{ $category?->id === $activeMain->id ? 'active' : '' }}">{{ __('All :cat', ['cat' => $activeMain->label()]) }}</a>
                @foreach ($subs as $sub)
                    <a href="{{ request()->fullUrlWithQuery(['category' => $sub->slug, 'page' => null]) }}" class="{{ $category?->id === $sub->id ? 'active' : '' }}">{{ $sub->label() }}</a>
                @endforeach
            </nav>
        @endif

        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                {!! icon('search') !!}
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search title, author or ISBN') }}" aria-label="{{ __('Search books') }}">
            </form>
            <span class="tl-count">{{ __(':count items', ['count' => num($books->total())]) }}</span>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <select name="sort" class="select" data-autosubmit aria-label="{{ __('Sort') }}">
                    @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected((string) request('sort') === $v)>{{ $l }}</option>@endforeach
                </select>
            </form>
        </div>

        <div class="tp-layout">
            <aside class="tp-filters">
                <details open>
                    <summary>{!! icon('filter') !!} {{ __('Find your book') }}</summary>
                    <form method="GET" class="tp-filter-form">
                        @foreach (request()->except(['programme', 'year', 'subject', 'type', 'in_stock', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                        <label class="tp-fld">
                            <span>{{ __('Programme') }}</span>
                            <select name="programme" class="select" data-autosubmit data-reset="year,subject">
                                <option value="">{{ __('All programmes') }}</option>
                                @foreach ($programmes as $p)<option value="{{ $p->slug }}" @selected(request('programme') === $p->slug)>{{ $p->short_name ?: $p->name }}</option>@endforeach
                            </select>
                        </label>
                        <label class="tp-fld">
                            <span>{{ __('Year / Semester') }}</span>
                            <select name="year" class="select" data-autosubmit data-reset="subject" @disabled($years->isEmpty())>
                                <option value="">{{ __('All years') }}</option>
                                @foreach ($years as $y)<option value="{{ $y->id }}" @selected((string) request('year') === (string) $y->id)>{{ __($y->name) }}</option>@endforeach
                            </select>
                        </label>
                        <label class="tp-fld">
                            <span>{{ __('Subject') }}</span>
                            <select name="subject" class="select" data-autosubmit>
                                <option value="">{{ __('All subjects') }}</option>
                                {{-- Same subject name can exist under several programmes, so group them when no programme is chosen. --}}
                                @foreach ($subjects->groupBy(fn ($s) => $programme ? '' : ($s->programme?->short_name ?: $s->programme?->name ?: __('General'))) as $group => $items)
                                    @if ($group !== '')<optgroup label="{{ $group }}">@endif
                                    @foreach ($items as $s)<option value="{{ $s->id }}" @selected((string) request('subject') === (string) $s->id)>{{ $s->label() }}</option>@endforeach
                                    @if ($group !== '')</optgroup>@endif
                                @endforeach
                            </select>
                        </label>
                        <label class="tp-fld">
                            <span>{{ __('Book type') }}</span>
                            <select name="type" class="select" data-autosubmit>
                                <option value="">{{ __('All types') }}</option>
                                @foreach ($bookTypes as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach
                            </select>
                        </label>
                        <label class="check tp-stock">
                            <input type="checkbox" name="in_stock" value="1" data-autosubmit @checked(request('in_stock'))>
                            <span>{{ __('In stock only') }}</span>
                        </label>
                        @if (collect(['programme', 'year', 'subject', 'type', 'in_stock'])->contains(fn ($k) => request()->filled($k)))
                            <a href="{{ request()->fullUrlWithQuery(['programme' => null, 'year' => null, 'subject' => null, 'type' => null, 'in_stock' => null, 'page' => null]) }}" class="tp-clear">{{ __('Clear filters') }}</a>
                        @endif
                    </form>
                </details>
            </aside>

            <div class="tp-main">
                @if ($books->count())
                    <div class="ts-grid">
                        @foreach ($books as $book)@include('site.partials.book-card', ['book' => $book])@endforeach
                    </div>
                    {{ $books->links() }}
                @else
                    <div class="ll-soon tp-empty">{!! icon('book') !!}<h3>{{ __('No items match') }}</h3><p><a href="{{ route('books.index') }}">{{ __('See all books') }}</a></p></div>
                @endif
            </div>
        </div>

        <div class="ts-promise">
            <div>{!! icon('truck') !!}<span><strong>{{ __('Delivery across Bangladesh') }}</strong><small>{{ __(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days')) }}</small></span></div>
            <div>{!! icon('cash') !!}<span><strong>{{ __('Cash on delivery') }}</strong><small>{{ __('Or pay by bKash, Nagad and Rocket') }}</small></span></div>
            <div>{!! icon('graduation') !!}<span><strong>{{ __('Books with courses') }}</strong><small>{{ __('Some courses include the printed book at no extra cost') }}</small></span></div>
        </div>
    </div>
</section>
@endsection
