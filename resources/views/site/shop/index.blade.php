@extends('layouts.site')
@section('title', $category ? $category->label() : __('Shop'))
@section('description', __('Nursing admission books, question banks, model test books, OMR sheets and reference books with delivery across Bangladesh. Pay by bKash or cash on delivery.'))

@php
    $sorts = ['' => __('Recommended'), 'popular' => __('Best selling'), 'newest' => __('Newest'), 'price_low' => __('Price: low to high'), 'price_high' => __('Price: high to low')];
@endphp

@section('content')
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}@if ($category)<a href="{{ route('books.index') }}">{{ __('Shop') }}</a>{!! icon('chevron-right') !!}<span>{{ $category->label() }}</span>@else<span>{{ __('Shop') }}</span>@endif</nav>
        <h1>{{ $category ? $category->label() : __('Books and study materials') }}</h1>
        <p>{{ __('Books written for your exam, question banks, model tests and OMR sheets. Delivery inside Dhaka :in, outside Dhaka :out.', ['in' => money(setting('delivery_inside', 70)), 'out' => money(setting('delivery_outside', 130))]) }}</p>
    </div>
</section>

<section class="tl-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips" aria-label="{{ __('Shop categories') }}">
            <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}" class="{{ ! $category ? 'active' : '' }}">{{ __('All') }} <b>{{ num($allCount) }}</b></a>
            @foreach ($groups as $g)
                <a href="{{ request()->fullUrlWithQuery(['category' => $g->slug, 'page' => null]) }}" class="{{ $category?->id === $g->id ? 'active' : '' }}">{{ $g->label() }} <b>{{ num($g->books_count) }}</b></a>
            @endforeach
        </nav>

        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                {!! icon('search') !!}
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search title, author or ISBN') }}" aria-label="{{ __('Search books') }}">
            </form>
            <a href="{{ request()->fullUrlWithQuery(['in_stock' => request('in_stock') ? null : 1, 'page' => null]) }}" class="ts-stock {{ request('in_stock') ? 'active' : '' }}">{!! icon('check-circle') !!} {{ __('In stock only') }}</a>
            <span class="tl-count">{{ __(':count items', ['count' => num($books->total())]) }}</span>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <select name="sort" class="select" data-autosubmit aria-label="{{ __('Sort') }}">
                    @foreach ($sorts as $v => $l)<option value="{{ $v }}" @selected((string) request('sort') === $v)>{{ $l }}</option>@endforeach
                </select>
            </form>
        </div>

        @if ($books->count())
            <div class="ts-grid">
                @foreach ($books as $book)@include('site.partials.book-card', ['book' => $book])@endforeach
            </div>
            {{ $books->links() }}
        @else
            <div class="ll-soon tp-empty">{!! icon('book') !!}<h3>{{ __('No items match') }}</h3><p><a href="{{ route('books.index') }}">{{ __('See all items') }}</a></p></div>
        @endif

        <div class="ts-promise">
            <div>{!! icon('truck') !!}<span><strong>{{ __('Delivery across Bangladesh') }}</strong><small>{{ __(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days')) }}</small></span></div>
            <div>{!! icon('cash') !!}<span><strong>{{ __('Cash on delivery') }}</strong><small>{{ __('Or pay by bKash, Nagad and Rocket') }}</small></span></div>
            <div>{!! icon('graduation') !!}<span><strong>{{ __('Books with courses') }}</strong><small>{{ __('Some courses include the printed book at no extra cost') }}</small></span></div>
        </div>
    </div>
</section>
@endsection
