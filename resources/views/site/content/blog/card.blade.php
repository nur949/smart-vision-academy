<a href="{{ $post->url() }}" class="ct-post">
    <span class="ct-post-media">
        @if ($post->cover)
            <img src="{{ media($post->cover) }}" alt="" loading="lazy" width="600" height="315">
        @else
            <span class="ct-post-art">{!! icon('book-open') !!}</span>
        @endif
    </span>
    <span class="ct-post-body">
        <span class="ct-meta">
            @if ($post->categoryLabel())<span class="tg">{{ __($post->categoryLabel()) }}</span>@endif
            <span>{{ local_date($post->published_at, 'd M Y') }}</span>
            <span>{{ __(':n min read', ['n' => num($post->reading_minutes)]) }}</span>
        </span>
        <strong class="ct-post-title">{{ $post->title }}</strong>
        @if (! empty($post->excerpt))<span class="ct-post-ex">{{ \Illuminate\Support\Str::limit($post->excerpt, 140) }}</span>@endif
    </span>
</a>
