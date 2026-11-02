{{-- Star breakdown for a course page. Pass $course. Counts every approved review, not just the ones listed. --}}
@php
    $counts = cache()->remember('stories.rating.'.$course->id, 600, fn () => \App\Models\CourseReview::where('course_id', $course->id)
        ->where('is_approved', true)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating')->all());
    $total = array_sum($counts);
    $average = $total ? array_sum(array_map(fn ($r, $c) => $r * $c, array_keys($counts), $counts)) / $total : 0;
@endphp
@include('site.stories.partials.assets')
@if ($total)
<div class="st-summary">
    <div class="st-summary-avg">
        <strong>{{ num(number_format($average, 1)) }}</strong>
        <span class="stars" aria-hidden="true">@for ($k = 1; $k <= 5; $k++){!! icon('star', 'icon '.($k <= round($average) ? 'on' : '')) !!}@endfor</span>
        <small>{{ __(':count reviews', ['count' => num($total)]) }}</small>
    </div>
    <ul class="st-bars" aria-label="{{ __('Rating breakdown') }}">
        @for ($star = 5; $star >= 1; $star--)
            @php $n = (int) ($counts[$star] ?? 0); $pct = $total ? round($n / $total * 100) : 0; @endphp
            <li>
                <span class="st-bar-label">{{ __(':n star', ['n' => num($star)]) }}</span>
                <span class="st-bar" role="img" aria-label="{{ __(':n star', ['n' => num($star)]) }}: {{ num($n) }}"><i style="width: {{ $pct }}%"></i></span>
                <span class="st-bar-count">{{ num($n) }}</span>
            </li>
        @endfor
    </ul>
</div>
@endif
