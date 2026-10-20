@php
    $r = $resource;
    $cls = $r->type === 'video' ? 'video' : (in_array($r->type, ['model_test', 'practice']) ? 'test' : '');
    $action = $r->video_url || $r->type === 'video' ? __('Watch') : ($r->exam_id ? __('Open test') : ($r->file ? ($r->allow_download ? __('Preview / Download') : __('Preview')) : __('Open')));
@endphp
<a href="{{ $r->url() }}" class="res-card">
    <span class="res-icon {{ $cls }}">{!! icon($r->typeIcon()) !!}</span>
    <span>
        <span class="tag {{ $r->access === 'public' ? 'tag-teal' : 'tag-blue' }}">{{ __($r->typeLabel()) }}{{ $r->access !== 'public' ? ' · '.__('Login required') : '' }}</span>
        <h3>{{ $r->title }}</h3>
        @if ($r->description)<p>{{ \Illuminate\Support\Str::limit($r->description, 90) }}</p>@endif
        <small class="muted">{{ collect([$r->page_count ? __(':n pages', ['n' => num($r->page_count)]) : null, $r->file_size, $r->edition, $r->duration, __('Updated :date', ['date' => local_date($r->updated_at, 'd M Y')])])->filter()->implode(' · ') }}</small>
        <b class="res-act">{{ $action }} {!! icon('arrow-right') !!}</b>
    </span>
</a>