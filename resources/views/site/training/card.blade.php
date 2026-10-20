@php $av = $t->availability(); @endphp
<article class="tr-card">
    <a href="{{ $t->url() }}" class="ph">@if ($t->image)<img src="{{ media($t->image) }}" alt="{{ $t->title }}" loading="lazy">@else<span class="sv-ph">{!! icon('award') !!}</span>@endif</a>
    <div class="bd">
        <div class="tr-meta"><span class="tr-badge {{ $av }}">{{ __($t->availabilityLabel()) }}</span>@if ($t->categoryLabel())<span>{{ __($t->categoryLabel()) }}</span>@endif</div>
        <h3><a href="{{ $t->url() }}">{{ $t->title }}</a></h3>
        <div class="tr-meta">
            <span>{!! icon('monitor') !!} {{ __(\App\Models\Taxonomy::TRAINING_MODES[$t->mode] ?? 'Offline') }}</span>
            @if ($t->starts_at)<span>{!! icon('calendar') !!} {{ local_date($t->starts_at, 'd M Y') }}</span>@endif
            @if ($t->duration_hours)<span>{!! icon('clock') !!} {{ __(':n h', ['n' => num((float) $t->duration_hours)]) }}</span>@endif
            @if ($t->trainer)<span>{!! icon('user') !!} {{ $t->trainer }}</span>@endif
        </div>
        @if ($t->audience)<p class="small muted" style="margin:0">{{ \Illuminate\Support\Str::limit($t->audience, 90) }}</p>@endif
        <div class="tr-foot">
            <strong>{{ $t->isFree() ? __('Free') : money($t->fee) }}</strong>
            <span class="sv-actions"><a href="{{ $t->url() }}" class="btn btn-sm btn-outline">{{ __('View details') }}</a>@if ($av === 'open')<a href="{{ $t->url() }}#register" class="btn btn-sm btn-primary">{{ __('Register') }}</a>@elseif ($av === 'coming_soon')<a href="{{ $t->url() }}#interest" class="btn btn-sm btn-primary">{{ __('Express interest') }}</a>@endif</span>
        </div>
    </div>
</article>
