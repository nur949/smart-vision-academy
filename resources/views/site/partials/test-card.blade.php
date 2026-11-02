@php
    $x = $exam;
    $st = $x->statusLabel();
    $qCount = $x->questions_count ?? $x->questions()->count();
    $marks = isset($x->marks_total) ? (float) $x->marks_total : $x->totalMarks();
    $tier = $x->accessTier();
    $palette = ['#b51d21', '#13235f', '#0f766e', '#7c3aed', '#c2410c', '#1d4ed8'];
    $c = $palette[$x->id % count($palette)];
    $words = array_values(array_filter(preg_split('/\s+/', trim(preg_replace('/\b(free|model|test|quick|exam)\b/i', '', $x->title)))));
    $big = \Illuminate\Support\Str::upper(implode(' ', array_slice($words, 0, 2)) ?: 'MODEL');
@endphp
<article class="test-card">
    <a href="{{ route('exams.show', $x->slug) }}" class="test-thumb" style="--c: {{ $c }}" aria-label="{{ $x->title }}">
        <span class="lbl">{{ $x->tier === 'paid' ? __('PAID TEST') : ($x->isPublic() ? __('FREE TEST') : ($x->access === 'course' ? __('COURSE TEST') : __('MEMBER TEST'))) }}</span>
        <strong>{{ $big }}</strong>
        <em>{{ __('MODEL TEST') }}</em>
        <span class="inc"><span><b>{{ num($qCount) }}</b>{{ __('QUESTIONS') }}</span><span><b>{{ num($x->duration_minutes) }}</b>{{ __('MINUTES') }}</span></span>
        @if ($st === 'Upcoming')<span class="flag">{{ __('Upcoming') }}</span>@endif
    </a>
    <div class="test-body">
        <div class="test-meta"><span class="test-tier tier-{{ strtolower($tier) }}">{{ __($tier) }}</span>@if ($st === 'Live' && $x->ends_at)<small>{{ __('Closes :d', ['d' => local_date($x->ends_at, 'd M, h:i A')]) }}</small>@elseif ($st === 'Ended')<small>{{ __('Ended') }}</small>@endif</div>
        <h3><a href="{{ route('exams.show', $x->slug) }}">{{ $x->title }}</a></h3>
        <div class="test-stats">
            <span>{!! icon('timer') !!} {{ __(':n min', ['n' => num($x->duration_minutes)]) }}</span>
            <span>{!! icon('list') !!} {{ __(':n questions', ['n' => num($qCount)]) }}</span>
            <span>{!! icon('award') !!} {{ __(':n marks', ['n' => num($marks)]) }}</span>
            @if ((float) $x->negative_mark > 0)<span>{!! icon('minus') !!} {{ __(':n negative', ['n' => num((float) $x->negative_mark)]) }}</span>@endif
        </div>
        @if ($st === 'Upcoming')
            <a href="{{ route('exams.show', $x->slug) }}" class="test-btn line">{{ __('Starts :d', ['d' => local_date($x->starts_at, 'd M, h:i A')]) }}</a>
        @else
            <a href="{{ route('exams.show', $x->slug) }}" class="test-btn">{{ $st === 'Ended' ? __('See merit list') : __('Start Test') }}</a>
        @endif
    </div>
</article>
