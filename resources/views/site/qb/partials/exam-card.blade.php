@php
    $canRun = $paper->mcq_count > 0 && $paper->paper_type !== 'written';
    $canPractise = $paper->mcq_count > 0 && $paper->answers_released;
@endphp
<article class="qx-card">
    <a href="{{ $paper->url() }}" class="qx-card-t">{{ $paper->label() }}</a>
    <div class="qx-card-m">
        @if ($paper->mcq_count)<span><b>{{ num($paper->mcq_count) }}</b> MCQ</span>@endif
        @if ($paper->cq_count)<span><b>{{ num($paper->cq_count) }}</b> {{ __('CQ') }}</span>@endif
        @if ($paper->original_minutes)<span><b>{{ num($paper->original_minutes) }}</b> {{ __('Min') }}</span>@endif
        @if ($paper->exam_date)<span>{{ local_date($paper->exam_date) }}</span>@elseif ($paper->year)<span>{{ num($paper->year) }}</span>@endif
        @if (in_array($paper->id, $done ?? [], true))<span class="qx-done">{!! icon('check-circle') !!} {{ __('Done') }}</span>@endif
    </div>
    <div class="qx-card-a">
        @if ($canRun)<a href="{{ route('qb.paper.intro', $paper->slug) }}" class="qx-btn-plain">{{ __('Start Exam') }}</a>@endif
        @if ($canPractise)<a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="qx-btn-soft">{!! icon('play-circle') !!} {{ __('Practice') }}</a>@endif
        @includeWhen(view()->exists('site.challenge.partials.button') && Route::has('challenge.create'), 'site.challenge.partials.button', ['paper' => $paper, 'class' => 'qx-btn-plain qx-btn-ch', 'label' => __('Challenge')])
        @if (! $canRun && ! $canPractise)<a href="{{ $paper->url() }}" class="qx-btn-plain">{!! icon('book-open') !!} {{ __('Read questions') }}</a>@endif
    </div>
</article>
