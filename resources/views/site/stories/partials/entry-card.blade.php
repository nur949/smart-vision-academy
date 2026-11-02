{{-- One passed student. Pass $e (SuccessEntry). --}}
<article class="st-entry {{ $e->is_featured ? 'is-featured' : '' }}">
    <div class="st-entry-photo">
        @if ($e->photo && ! $e->isAnonymous())
            <img src="{{ media($e->photo) }}" alt="{{ $e->displayName() }}" loading="lazy" width="320" height="320">
        @else
            <span class="st-entry-mono" aria-hidden="true">{{ $e->isAnonymous() ? 'SV' : initials($e->name) }}</span>
        @endif
        @if ($e->merit_position)<span class="st-merit">{{ __('Merit :n', ['n' => num($e->merit_position)]) }}</span>@endif
    </div>
    <div class="st-entry-body">
        <h3>{{ $e->displayName() }}</h3>
        <p class="st-entry-result">{{ $e->result }}</p>
        <dl class="st-entry-meta">
            <div><dt>{{ __('Exam') }}</dt><dd>{{ __($e->examLabel()) }}, {{ num($e->year) }}</dd></div>
            @if ($e->batch)<div><dt>{{ __('Batch') }}</dt><dd>{{ $e->batch }}</dd></div>@endif
            @if ($e->course)<div><dt>{{ __('Course') }}</dt><dd><a href="{{ route('courses.show', $e->course->slug) }}">{{ $e->course->title }}</a></dd></div>@endif
        </dl>
        @if ($e->quote)<blockquote>{{ \Illuminate\Support\Str::limit($e->quote, 180) }}</blockquote>@endif
        @if ($e->current_institution)
            <p class="st-now">{!! icon('briefcase') !!} <span>{{ collect([$e->current_position, $e->current_institution, $e->country])->filter()->implode(', ') }}</span></p>
        @endif
    </div>
</article>
