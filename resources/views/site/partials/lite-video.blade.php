{{-- Poster first, player on demand: keeps third-party video scripts off the page until someone wants to watch. --}}
@php
    $embed = video_embed($url ?? null);
    $poster = $poster ?? youtube_thumb($url ?? null);
@endphp
@if ($embed)
    <div class="lite-video" x-data="liteVideo" data-src="{{ $embed }}">
        <button type="button" class="lv-poster" x-show="idle" @click="play" aria-label="{{ __('Play video: :t', ['t' => $title ?? __('Sample class')]) }}">
            @if ($poster)<img src="{{ $poster }}" alt="" loading="lazy" width="640" height="360">@endif
            <span class="lv-play">{!! icon('play') !!}</span>
            @if (! empty($title))<span class="lv-cap">{{ $title }}</span>@endif
        </button>
        <template x-if="playing">
            <iframe :src="src" title="{{ $title ?? __('Sample class') }}" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
        </template>
    </div>
@endif
