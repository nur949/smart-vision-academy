@php
    $total = $paper->mcq + $paper->written;
    $canRun = $paper->mcq > 0 && $paper->paper_type !== 'written';
    $canPractise = $paper->mcq > 0 && $paper->answers_released;
    $pct = $progress[$paper->id] ?? null;
@endphp
<article class="jp-row">
    <div class="jp-row-main">
        <a href="{{ $paper->url() }}" class="jp-row-t">{{ $paper->label() }}</a>
        <div class="jp-row-m">
            <span><b>{{ num($total) }}</b> {{ __('questions') }}</span>
            @if ($paper->mcq)<span>MCQ {{ num($paper->mcq) }}</span>@endif
            @if ($paper->written)<span>{{ __('Written') }} {{ num($paper->written) }}</span>@endif
            <span>{!! icon('calendar') !!} {{ $paper->exam_date ? local_date($paper->exam_date) : ($paper->year ? num($paper->year) : __('Date not known')) }}</span>
            @if ($paper->is_free)<span class="jp-free">{{ __('Free') }}</span>@endif
        </div>
    </div>
    @auth
        <div class="jp-row-p" title="{{ __('Your progress') }}">
            <span class="jp-meter"><span style="width: {{ (int) $pct }}%"></span></span>
            <small>{{ num((int) $pct) }}%</small>
        </div>
    @endauth
    <div class="jp-row-a">
        @if ($canPractise)
            <a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="qx-btn-soft">{!! icon('play-circle') !!} {{ __('Practice') }}</a>
        @elseif ($canRun)
            <a href="{{ route('qb.paper.intro', $paper->slug) }}" class="qx-btn-plain">{{ __('Start Exam') }}</a>
        @else
            <a href="{{ $paper->url() }}" class="qx-btn-plain">{!! icon('book-open') !!} {{ __('Read questions') }}</a>
        @endif
        @if ($canBuild && $paper->qb_institution_id)
            <a href="{{ route('student.eqb.index', array_filter(['institution' => $paper->qb_institution_id, 'type' => in_array($paper->paper_type, ['mcq', 'written'], true) ? $paper->paper_type : null])) }}" class="qx-btn-plain">{!! icon('pen') !!} {{ __('Create question paper') }}</a>
        @endif
    </div>
</article>
