@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Blog and study tips'))
@section('description', __('Study tips, exam guides and career advice for nursing and midwifery students in Bangladesh.'))
@include('site.content.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Blog' => null], 'title' => 'Blog and study tips', 'text' => 'Exam guides, study methods and career advice from our teachers.'])
<section class="page-body"><div class="container">
    <div class="ct-toolbar">
        <div class="blog-bar">
            <a href="{{ route('blog.index', array_filter(['q' => $search])) }}" class="{{ $category ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach (\App\Models\BlogPost::CATEGORIES as $k => $l)<a href="{{ route('blog.index', array_filter(['category' => $k, 'q' => $search])) }}" class="{{ $category === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
        </div>
        <form method="GET" action="{{ route('blog.index') }}" class="ct-search" role="search">
            @if ($category)<input type="hidden" name="category" value="{{ $category }}">@endif
            <label class="sr-only" for="ct-blog-q">{{ __('Search articles') }}</label>
            <input type="search" id="ct-blog-q" name="q" value="{{ $search }}" class="input" placeholder="{{ __('Search articles') }}" maxlength="100">
            <button class="btn btn-primary" aria-label="{{ __('Search') }}">{!! icon('search') !!}</button>
        </form>
    </div>

    @if ($search !== '')
        <p class="muted ct-result-note">{{ __(':n results for ":q"', ['n' => num($posts->total()), 'q' => $search]) }} <a href="{{ route('blog.index', array_filter(['category' => $category])) }}">{{ __('Clear search') }}</a></p>
    @endif

    @if ($featured)
        <a href="{{ $featured->url() }}" class="ct-feature">
            <span class="ct-feature-media">
                @if ($featured->cover)<img src="{{ media($featured->cover) }}" alt="" width="900" height="473">@else<span class="ct-post-art">{!! icon('book-open') !!}</span>@endif
            </span>
            <span class="ct-feature-body">
                <span class="ct-meta">
                    @if ($featured->categoryLabel())<span class="tg">{{ __($featured->categoryLabel()) }}</span>@endif
                    <span>{{ local_date($featured->published_at, 'd M Y') }}</span>
                </span>
                <strong>{{ $featured->title }}</strong>
                @if ($featured->excerpt)<span class="ct-post-ex">{{ $featured->excerpt }}</span>@endif
                <span class="ct-more">{{ __('Read the article') }} {!! icon('arrow-right') !!}</span>
            </span>
        </a>
    @endif

    <div class="ct-post-grid">
        @forelse ($posts as $post)
            @continue($featured && $post->id === $featured->id)
            @include('site.content.blog.card', ['post' => $post])
        @empty
            <div class="empty">{!! icon('book-open') !!}<h3>{{ $search !== '' ? __('No article matches your search') : __('Nothing published yet') }}</h3></div>
        @endforelse
    </div>
    {{ $posts->links() }}
</div></section>
@endsection
