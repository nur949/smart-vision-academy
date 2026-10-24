@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Result: :t', ['t' => $exam->title]))
@push('robots')<meta name="robots" content="noindex">@endpush

@php
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $pct = $visible ? (float) $attempt->percentage : 0;
    $practice = $exam->is_practice;
    $reasons = ['tab_switch' => __('Submitted automatically after leaving the exam screen.'), 'time' => __('Submitted automatically when the time ended.')];
@endphp

@section('content')
<section class="tr-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}@if ($practice)<a href="{{ Route::has('practice.index') ? route('practice.index') : route('exams.index') }}">{{ __('MCQ practice') }}</a>@else<a href="{{ route('exams.index') }}">{{ __('Model tests') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('exams.show', $exam->slug) }}">{{ $exam->title }}</a>@endif</nav>
        <div class="tr-grid">
            <div class="tr-ring" style="--p: {{ min(100, max(0, $pct)) }}">
                <div>@if ($visible)<strong>{{ num((float) $attempt->final_marks) }}</strong><span>{{ __('of :n marks', ['n' => num((float) $attempt->total_marks)]) }}</span>@else<strong class="sm">{{ __('Pending') }}</strong><span>{{ $attempt->status === 'submitted' ? __('Being marked') : __('Not published') }}</span>@endif</div>
            </div>
            <div class="tr-main">
                <small>{{ __('Attempt :code', ['code' => $attempt->attempt_code]) }}</small>
                <h1>{{ $exam->title }}</h1>
                <p class="tr-who">{{ $attempt->candidateName() }}@if ($attempt->submit_reason && isset($reasons[$attempt->submit_reason])) · {{ $reasons[$attempt->submit_reason] }}@endif</p>
                @if ($visible)
                    <div class="tr-stats">
                        <div class="g"><b>{{ num($attempt->correct) }}</b><span>{{ __('Correct') }}</span></div>
                        <div class="r"><b>{{ num($attempt->wrong) }}</b><span>{{ __('Wrong') }}</span></div>
                        <div><b>{{ num($attempt->unanswered) }}</b><span>{{ __('Skipped') }}</span></div>
                        <div><b>-{{ num((float) $attempt->negative_marks) }}</b><span>{{ __('Negative') }}</span></div>
                        <div><b>{{ $attempt->durationLabel() }}</b><span>{{ __('Time taken') }}</span></div>
                        @if ($attempt->merit_position)<div class="p"><b>#{{ num($attempt->merit_position) }}</b><span>{{ __('of :n candidates', ['n' => num($candidates)]) }}</span></div>@endif
                    </div>
                @else
                    <p>{{ __('Your answers were submitted on :d.', ['d' => local_date($attempt->submitted_at, 'd M Y, h:i A')]) }} {{ $attempt->status === 'submitted' ? __('Written answers are being marked by the exam team.') : __('The result will appear here when the exam team publishes it.') }}</p>
                @endif
                <div class="tr-actions">
                    @if (! $practice && $exam->resultsReleased())<a href="{{ route('exams.merit', $exam->slug) }}" class="tbtn tbtn-purple">{!! icon('trophy') !!} {{ __('Leaderboard') }}</a>@endif
                    @if ($showExplain || $visible)<a href="#review" class="tbtn tbtn-ghost">{!! icon('check-circle') !!} {{ __('Answer review') }}</a>@endif
                    @if ($practice && Route::has('practice.index'))<a href="{{ route('practice.index') }}" class="tbtn tbtn-green">{!! icon('refresh') !!} {{ __('New practice set') }}</a>@else<a href="{{ route('exams.index') }}" class="tbtn tbtn-ghost">{{ __('More tests') }}</a>@endif
                    @guest<a href="{{ route('login') }}" class="tbtn tbtn-ghost">{{ __('Save results to an account') }}</a>@endguest
                </div>
            </div>
        </div>
    </div>
</section>

@if ($showExplain || $visible)
<section class="tr-body" id="review">
    <div class="container tr-review">
        <div class="tr-review-head">
            <h2>{{ __('Answer review') }}</h2>
            <div class="tr-filter" role="group" aria-label="{{ __('Filter') }}">
                <button type="button" class="active" data-rf="all">{{ __('All') }}</button>
                <button type="button" data-rf="wrong">{{ __('Wrong') }}</button>
                <button type="button" data-rf="skip">{{ __('Skipped') }}</button>
                <button type="button" data-rf="right">{{ __('Correct') }}</button>
            </div>
        </div>
        @if ($attempt->feedback)<div class="tr-feedback">{{ __('Feedback from the examiner: :f', ['f' => $attempt->feedback]) }}</div>@endif
        @foreach ($questions as $i => $q)
            @php
                $a = $answers->get($q->id);
                $kind = ! $q->isMcq() ? 'written' : (! $a || $a->selected_option === null ? 'skip' : ($a->is_correct ? 'right' : 'wrong'));
            @endphp
            <article class="tr-q {{ $kind }}" data-kind="{{ $kind }}">
                <div class="tr-q-head">
                    <span class="no">{{ __('Question :n', ['n' => num($i + 1)]) }}</span>
                    @if ($kind === 'skip')<span class="st">{{ __('Skipped') }}</span>@elseif ($kind === 'right')<span class="st g">{{ __('Correct') }}</span>@elseif ($kind === 'wrong')<span class="st r">{{ __('Wrong') }}</span>@else<span class="st">{{ $a?->marks_awarded !== null ? num((float) $a->marks_awarded).' / '.num((float) ($q->pivot->marks ?? $q->marks)) : __('Not marked yet') }}</span>@endif
                </div>
                <div class="tr-q-text">{{ $q->question }}</div>
                @if ($q->image)<img src="{{ media($q->image) }}" alt="" class="tr-q-img">@endif
                @if ($q->isMcq())
                    <div class="tr-opts">
                        @foreach ($q->options ?? [] as $oi => $opt)
                            @php $chosen = $a && $a->selected_option !== null && (int) $a->selected_option === $oi; $right = $showExplain && (int) $q->correct_option === $oi; @endphp
                            <div class="tr-opt {{ $right ? 'right' : ($chosen && ! $a->is_correct && $showExplain ? 'wrong' : ($chosen ? 'mine' : '')) }}"><span class="l">{{ $L[$oi] ?? $oi + 1 }}</span><span>{{ $opt }}</span>@if ($chosen)<em>{{ __('Your answer') }}</em>@endif</div>
                        @endforeach
                    </div>
                @else
                    <div class="tr-written">{{ $a?->answer_text ?: __('No answer written.') }}</div>
                    @if ($a?->feedback)<div class="tr-explain">{{ __('Examiner: :f', ['f' => $a->feedback]) }}</div>@endif
                @endif
                @if ($showExplain && $q->explanation)<div class="tr-explain"><b>{{ __('Explanation') }}</b> {{ $q->explanation }}</div>@endif
            </article>
        @endforeach
    </div>
</section>
@endif

@if ($popup && $visible)
    <div class="tr-pop" data-pop role="dialog" aria-modal="true" aria-labelledby="tr-pop-t">
        <div class="tr-pop-box">
            <div class="tr-ring sm" style="--p: {{ min(100, max(0, $pct)) }}"><div><strong>{{ num(round($pct)) }}%</strong></div></div>
            <h2 id="tr-pop-t">{{ $pct >= 80 ? __('Excellent work!') : ($pct >= 50 ? __('Good effort!') : __('Keep practising!')) }}</h2>
            <p>{{ __('You scored :m out of :t.', ['m' => num((float) $attempt->final_marks), 't' => num((float) $attempt->total_marks)]) }}@if ($attempt->merit_position) {{ __('Your merit position is :p.', ['p' => num($attempt->merit_position)]) }}@endif</p>
            <div class="tr-pop-stats">
                <div class="g"><b>{{ num($attempt->correct) }}</b><small>{{ __('Correct') }}</small></div>
                <div class="r"><b>{{ num($attempt->wrong) }}</b><small>{{ __('Wrong') }}</small></div>
                <div><b>{{ num($attempt->unanswered) }}</b><small>{{ __('Skipped') }}</small></div>
            </div>
            <div class="tr-pop-act">
                <a href="#review" class="tbtn tbtn-red" data-pop-close>{{ __('See answers') }}</a>
                @if (! $practice && $exam->resultsReleased())<a href="{{ route('exams.merit', $exam->slug) }}" class="tbtn tbtn-ghostdark">{{ __('Leaderboard') }}</a>@endif
            </div>
            <button type="button" class="tr-pop-x" data-pop-close aria-label="{{ __('Close') }}">{!! icon('x') !!}</button>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    document.querySelectorAll('[data-pop-close]').forEach(function (b) { b.addEventListener('click', function () { var p = document.querySelector('[data-pop]'); if (p) p.remove(); }); });
    document.querySelectorAll('[data-rf]').forEach(function (b) {
        b.addEventListener('click', function () {
            var f = b.dataset.rf;
            document.querySelectorAll('[data-rf]').forEach(function (x) { x.classList.toggle('active', x === b); });
            document.querySelectorAll('[data-kind]').forEach(function (q) { q.hidden = f !== 'all' && q.dataset.kind !== f; });
        });
    });
})();
</script>
@endpush
