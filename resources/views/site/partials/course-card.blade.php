@php
    $c = $course;
    $color = $c->category?->color ?? $c->category?->parent?->color ?? '#E5383B';
    $off = $c->hasDiscount() ? round((1 - $c->price() / max(1, $c->fee)) * 100) : 0;
    $teacher = $c->instructor;
    $modeLabel = ['online' => __('Online'), 'offline' => __('Offline'), 'hybrid' => __('Online + offline')][$c->mode] ?? __('Online');
    $modeIcon = $c->mode === 'offline' ? 'map-pin' : ($c->mode === 'hybrid' ? 'layers' : 'monitor');
    $isOpen = $c->isOpen();
@endphp
<article class="course-card cc" style="--cc: {{ $color }}">
    <div class="cc-media">
        @if ($c->thumbnail)
            <img src="{{ media($c->thumbnail) }}" alt="" loading="lazy" width="600" height="375">
        @else
            <div class="course-art" style="--c: {{ $color }}">
                {!! icon($c->category?->icon ?? 'graduation', 'icon art-icon') !!}
                <strong>{{ \Illuminate\Support\Str::limit($c->title, 48) }}</strong>
            </div>
        @endif
        @if ($c->isFree())<span class="cc-badge free">{{ __('Free') }}</span>@elseif ($off >= 5)<span class="cc-badge">{{ num($off) }}% {{ __('OFF') }}</span>@endif
        @unless ($isOpen)<span class="cc-badge closed">{{ __('Admission closed') }}</span>@endunless
    </div>

    <div class="cc-body">
        <h3 class="cc-title"><a href="{{ $c->url() }}" class="cc-stretch">{{ $c->title }}</a></h3>
        @if ($teacher)<div class="cc-by">{{ $teacher->name }}</div>@endif

        <div class="cc-meta">
            <span class="cc-mode">{!! icon($modeIcon) !!} {{ $modeLabel }}</span>
            @if ($c->class_count)<span>{!! icon('play-circle') !!} {{ __(':count classes', ['count' => num($c->class_count)]) }}</span>@endif
            @if ($c->exam_count)<span>{!! icon('clipboard-check') !!} {{ __(':count exams', ['count' => num($c->exam_count)]) }}</span>@endif
        </div>

        <div class="cc-foot">
            <div class="cc-price">
                @if ($c->isFree())
                    <strong class="free">{{ __('Free') }}</strong>
                @else
                    <strong>{{ money($c->price()) }}</strong>
                    @if ($c->hasDiscount())<del>{{ money($c->fee) }}</del>@endif
                @endif
            </div>
            <span class="cc-go" aria-hidden="true">{{ $c->isFree() ? __('Join free') : __('Enroll') }} {!! icon('arrow-right') !!}</span>
        </div>
    </div>
</article>
