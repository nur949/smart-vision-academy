{{-- Video review: poster first, the player loads only after a click. Pass $v (VideoReview). --}}
@php $poster = $v->posterUrl(); $embed = $v->embedUrl(); $file = $v->video_path ? media($v->video_path) : null; @endphp
<article class="st-video">
    @if ($file || $embed)
        <div class="st-player" x-data="lazyVideo" data-src="{{ $file }}" data-embed="{{ $embed }}">
            <template x-if="isFile"><video :src="src" controls autoplay playsinline preload="none"></video></template>
            <template x-if="isEmbed"><iframe :src="src" title="{{ __('Video review by :name', ['name' => $v->name]) }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe></template>
            <button type="button" class="st-poster" x-show="idle" @click="play" aria-label="{{ __('Play video review by :name', ['name' => $v->name]) }}">
                @if ($poster)<img src="{{ $poster }}" alt="" loading="lazy" width="480" height="270">@endif
                <span class="st-play">{!! icon('play') !!}</span>
            </button>
            <noscript><a href="{{ $file ?: $v->video_url }}" class="st-poster-link" rel="noopener">{{ __('Watch the video') }}</a></noscript>
        </div>
    @elseif ($v->externalUrl())
        <a class="st-player st-poster" href="{{ $v->externalUrl() }}" target="_blank" rel="noopener nofollow">
            @if ($poster)<img src="{{ $poster }}" alt="" loading="lazy" width="480" height="270">@endif
            <span class="st-play">{!! icon('external') !!}</span>
            <span class="st-ext">{{ __('Watch on Facebook') }}</span>
        </a>
    @endif
    <div class="st-video-body">
        <strong>{{ $v->name }}</strong>
        <small>{{ collect([$v->batch, $v->course?->title])->filter()->implode(' · ') }}</small>
        @if ($v->quote)<p>{{ $v->quote }}</p>@endif
    </div>
</article>
