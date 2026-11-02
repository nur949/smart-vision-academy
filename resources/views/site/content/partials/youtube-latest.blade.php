@php
    $ytVideos = \App\Services\YouTubeFeed::latest(max(3, min(6, (int) setting('youtube_video_count', 3))));
@endphp
@if ($ytVideos)
@include('site.content.partials.assets', ['js' => true])
<section class="ct-yt" aria-labelledby="ct-yt-h">
    <div class="container">
        <div class="ct-yt-head">
            <h2 id="ct-yt-h">{{ __('Latest from our YouTube channel') }}</h2>
            @if (setting('youtube'))<a href="{{ setting('youtube') }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">{!! icon('youtube') !!} {{ __('Visit the channel') }}</a>@endif
        </div>
        <div class="ct-yt-grid">
            @foreach ($ytVideos as $v)
                <figure class="ct-yt-item">
                    <div class="ct-yt-frame" x-data="ytLite" data-id="{{ $v['id'] }}">
                        <template x-if="playing"><iframe :src="src" title="{{ $v['title'] }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></template>
                        <button type="button" class="ct-yt-play" x-show="idle" @click="play" aria-label="{{ __('Play video: :t', ['t' => $v['title']]) }}">
                            <img src="{{ $v['thumbnail'] }}" alt="" loading="lazy" width="480" height="360">
                            <span class="ct-yt-btn">{!! icon('play') !!}</span>
                        </button>
                    </div>
                    <figcaption>
                        <strong>{{ $v['title'] }}</strong>
                        @if ($v['published'])<small class="muted">{{ local_date($v['published'], 'd M Y') }}</small>@endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif
