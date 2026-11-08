@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: ($post->excerpt ?: \Illuminate\Support\Str::limit(strip_tags((string) $post->body), 160)))
@section('og_type', 'article')
@if ($post->cover)@section('og_image', media($post->cover))@endif
@include('site.content.partials.assets')
@php
    $author = $post->author;
    $ld = [
        '@'.'context' => 'https://schema.org',
        '@graph' => [
            array_filter([
                '@type' => 'BlogPosting',
                'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
                'description' => $post->excerpt,
                'image' => $post->cover ? media($post->cover) : null,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'inLanguage' => 'bn',
                'mainEntityOfPage' => url()->current(),
                'keywords' => $post->tags ? implode(', ', $post->tags) : null,
                'author' => $author ? ['@type' => 'Person', 'name' => $author->name] : ['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy')],
                'publisher' => array_filter(['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy'), 'logo' => logo_url() ? ['@type' => 'ImageObject', 'url' => logo_url()] : null]),
            ]),
            ['@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => __('Blog'), 'item' => route('blog.index')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $post->title, 'item' => url()->current()],
            ]],
        ],
    ];
@endphp
@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Blog' => route('blog.index'), $post->title => null], 'title' => $post->title, 'text' => $post->excerpt])
<section class="page-body"><div class="container detail-layout">
<article class="ct-article">
    <div class="sv-byline ct-meta">
        @if ($post->categoryLabel())<a href="{{ route('blog.index', ['category' => $post->category]) }}" class="tag tag-teal">{{ __($post->categoryLabel()) }}</a>@endif
        <span>{!! icon('calendar') !!} {{ local_date($post->published_at, 'd M Y') }}</span>
        <span>{!! icon('clock') !!} {{ __(':n min read', ['n' => num($post->reading_minutes)]) }}</span>
        @if ($author)<span>{!! icon('user') !!} {{ $author->name }}</span>@endif
    </div>
    @if ($post->cover)<img src="{{ media($post->cover) }}" alt="" class="ct-cover" width="1200" height="630">@endif
    @if ($post->body)<div class="prose">{!! $post->body !!}</div>@endif

    @if ($post->tags)
        <ul class="ct-tags" aria-label="{{ __('Tags') }}">@foreach ($post->tags as $tag)<li>{{ $tag }}</li>@endforeach</ul>
    @endif

    @if ($author)
        <div class="ct-author">
            @if ($author->avatar && media($author->avatar))
                <img src="{{ media($author->avatar) }}" alt="" width="64" height="64" loading="lazy">
            @else
                <span class="ct-author-init" aria-hidden="true">{{ initials($author->name) }}</span>
            @endif
            <div>
                <span class="muted small">{{ __('Written by') }}</span>
                <strong>{{ $author->name }}</strong>
                @if ($author->designation)<span class="muted small">{{ $author->designation }}</span>@endif
                @if ($author->bio)<p>{{ \Illuminate\Support\Str::limit($author->bio, 260) }}</p>@endif
            </div>
        </div>
    @endif

    <div class="fav-slot">@include('site.partials.fav-button', ['item' => $post])</div>
    <div class="sv-share mt-3"><span class="muted small">{{ __('Share:') }}</span> <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener">Facebook</a> <a href="https://wa.me/?text={{ urlencode($post->title.' '.url()->current()) }}" target="_blank" rel="noopener">WhatsApp</a></div>
</article>
<aside>
    @if ($related->isNotEmpty())
        <h2 class="ct-aside-h">{{ __('Read next') }}</h2>
        <div class="ct-related">
            @foreach ($related as $r)
                <a href="{{ $r->url() }}" class="ct-related-item">
                    @if ($r->categoryLabel())<span class="tg">{{ __($r->categoryLabel()) }}</span>@endif
                    <strong>{{ $r->title }}</strong>
                    <small class="muted">{{ local_date($r->published_at, 'd M Y') }} · {{ __(':n min read', ['n' => num($r->reading_minutes)]) }}</small>
                </a>
            @endforeach
        </div>
    @endif
    <a href="{{ route('courses.index') }}" class="btn btn-primary btn-block mt-2">{{ __('See our courses') }}</a>
    <a href="{{ route('blog.index') }}" class="btn btn-outline btn-block mt-2">{{ __('All articles') }}</a>
</aside>
</div></section>
@endsection
