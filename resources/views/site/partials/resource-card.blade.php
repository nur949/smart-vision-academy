@php
    $r = $resource;
    $cls = $r->type === 'video' ? 'video' : (in_array($r->type, ['model_test', 'practice']) ? 'test' : '');
    $action = $r->video_url || $r->type === 'video' ? 'Watch' : ($r->exam_id ? 'Open test' : ($r->file ? ($r->allow_download ? 'Preview / Download' : 'Preview') : 'Open'));
@endphp
<a href="{{ $r->url() }}" class="res-card">
    <span class="res-icon {{ $cls }}">{!! icon($r->typeIcon()) !!}</span>
    <span>
        <span class="tag {{ $r->access === 'public' ? 'tag-teal' : 'tag-blue' }}">{{ $r->typeLabel() }}{{ $r->access !== 'public' ? ' · Login required' : '' }}</span>
        <h3>{{ $r->title }}</h3>
        @if ($r->description)<p>{{ \Illuminate\Support\Str::limit($r->description, 90) }}</p>@endif
        <small class="muted">{{ collect([$r->page_count ? $r->page_count.' pages' : null, $r->file_size, $r->edition, $r->duration, 'Updated '.local_date($r->updated_at, 'd M Y')])->filter()->implode(' · ') }}</small>
        <b class="res-act">{{ $action }} {!! icon('arrow-right') !!}</b>
    </span>
</a>