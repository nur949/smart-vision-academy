@php
    $x = $exam;
    $st = $x->statusLabel();
    $qCount = $x->questions_count ?? $x->questions()->count();
    $palette = ['#b51d21', '#13235f', '#0f766e', '#7c3aed', '#c2410c', '#1d4ed8'];
    $c = $palette[$x->id % count($palette)];
    $words = array_values(array_filter(preg_split('/\s+/', trim(preg_replace('/\b(free|model|test|quick|exam)\b/i', '', $x->title)))));
    $big = \Illuminate\Support\Str::upper(implode(' ', array_slice($words, 0, 2)) ?: 'MODEL');
@endphp
<article class="test-card">
    <a href="{{ route('exams.show', $x->slug) }}" class="test-thumb" style="--c: {{ $c }}" aria-label="{{ $x->title }}">
        <span class="lbl">{{ $x->isPublic() ? 'FREE TEST' : ($x->access === 'course' ? 'COURSE TEST' : 'MEMBER TEST') }}</span>
        <strong>{{ $big }}</strong>
        <em>MODEL TEST</em>
        <span class="inc"><span><b>{{ $qCount }}</b>QUESTIONS</span><span><b>{{ $x->duration_minutes }}</b>MINUTES</span></span>
        @if ($st === 'Upcoming')<span class="flag">Upcoming</span>@endif
    </a>
    <div class="test-body">
        <h3><a href="{{ route('exams.show', $x->slug) }}">{{ $x->title }}</a></h3>
        <div class="test-stats">
            <span>{!! icon('timer') !!} {{ $x->duration_minutes }} min</span>
            <span>{!! icon('list') !!} {{ $qCount }} questions</span>
            @if ((float) $x->negative_mark > 0)<span>{!! icon('minus') !!} {{ (float) $x->negative_mark }} negative</span>@endif
        </div>
        @if ($st === 'Upcoming')
            <a href="{{ route('exams.show', $x->slug) }}" class="test-btn line">Starts {{ dhaka_time($x->starts_at, 'd M, h:i A') }}</a>
        @else
            <a href="{{ route('exams.show', $x->slug) }}" class="test-btn">{{ $st === 'Ended' ? 'See merit list' : 'Start Test' }}</a>
        @endif
    </div>
</article>
