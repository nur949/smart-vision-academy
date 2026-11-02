@php
    $r = $resource;
    $cls = $r->type === 'video' ? 'video' : (in_array($r->type, ['model_test', 'practice']) ? 'test' : '');
    $action = $r->video_url || $r->type === 'video' ? __('Watch') : ($r->exam_id ? __('Open test') : ($r->file ? ($r->allow_download ? __('Preview / Download') : __('Preview')) : __('Open')));
    // Book covers are portrait, so they sit whole on a tinted panel instead of being cropped like a wide thumbnail.
    $thumb = media($r->thumbnail);
    $cover = $thumb ? null : ($r->relationLoaded('book') ? media($r->book?->cover) : null);
@endphp
<a href="{{ $r->url() }}" class="res-card">
    <span class="res-media {{ $thumb ? '' : ($cover ? 'is-cover' : 'is-empty '.$cls) }}">
        @if ($thumb || $cover)
            <img src="{{ $thumb ?? $cover }}" alt="" loading="lazy" decoding="async" width="640" height="360">
        @else
            <span class="res-icon {{ $cls }}">{!! icon($r->typeIcon()) !!}</span>
        @endif
        <span class="tag {{ $r->access === 'public' ? 'tag-teal' : 'tag-blue' }}">{{ __($r->typeLabel()) }}{{ $r->access !== 'public' ? ' · '.__('Login required') : '' }}</span>
        @if ($r->video_url || $r->type === 'video')<span class="res-play">{!! icon('play-circle') !!}</span>@endif
    </span>
    <span class="res-body">
        <h3>{{ $r->title }}</h3>
        @if ($r->description)<p>{{ \Illuminate\Support\Str::limit($r->description, 90) }}</p>@endif
        <small class="muted">{{ collect([$r->page_count ? __(':n pages', ['n' => num($r->page_count)]) : null, $r->file_size, $r->edition, $r->duration, __('Updated :date', ['date' => local_date($r->updated_at, 'd M Y')])])->filter()->implode(' · ') }}</small>
        <span class="res-foot">
            <b class="res-act">{{ $action }} {!! icon('arrow-right') !!}</b>
            <span class="res-stats">
                <span>{!! icon('eye') !!} {{ num($r->view_count) }}<span class="sr-only"> {{ __('views') }}</span></span>
                <span>{!! icon('heart') !!} {{ num($r->like_count) }}<span class="sr-only"> {{ __('likes') }}</span></span>
                <span>{!! icon('message') !!} {{ num($r->comment_count) }}<span class="sr-only"> {{ __('comments') }}</span></span>
            </span>
        </span>
    </span>
</a>
