@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Free MCQ practice'))
@section('description', __('Build your own MCQ practice set for nursing admission, licensing, midwifery and government jobs. Pick subjects, count, time and negative marking.'))

@php
    $firstTrack = $tracks->keys()->first();
    $selTrack = old('track', request('track', $firstTrack));
    if (! $tracks->has($selTrack)) { $selTrack = $firstTrack; }
@endphp

@section('content')
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Practice') }}</span></nav>
        <h1>{{ __('Free MCQ practice') }}</h1>
        <p>{{ __('Choose your track, subjects and topics. Set the number of questions, time and negative marking, then practise with instant answers or take it like a real exam.') }}</p>
    </div>
</section>

<section class="tl-body">
    <div class="container">
        @if ($tracks->isEmpty())
            <div class="ll-soon tp-empty">{!! icon('clipboard-check') !!}<h3>{{ __('Questions are being added') }}</h3><p>{{ __('The question bank opens soon. Try a free model test meanwhile.') }}</p><a href="{{ route('exams.index') }}" class="tbtn tbtn-red">{{ __('Free model tests') }}</a></div>
        @else
        <form method="POST" action="{{ route('practice.start') }}" class="tp-grid" id="practice-form">
            @csrf
            <div class="tp-main">
                <div class="tp-step">
                    <h2><span>{{ num(1) }}</span> {{ __('Choose your track') }}</h2>
                    <div class="tp-tracks">
                        @foreach ($tracks as $key => $t)
                            <label class="tp-track">
                                <input type="radio" name="track" value="{{ $key }}" @checked($selTrack === $key)>
                                <span><strong>{{ $t['label'] }}</strong><small>{{ __(':n questions', ['n' => num($t['total'])]) }}</small></span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="tp-step">
                    <div class="tp-step-head">
                        <h2><span>{{ num(2) }}</span> {{ __('Subjects and topics') }}</h2>
                        <div class="tp-quick"><button type="button" data-all>{{ __('Select all') }}</button><button type="button" data-none>{{ __('Clear') }}</button></div>
                    </div>
                    <p class="tp-hint">{{ __('Leave everything unticked to practise from the whole track.') }}</p>
                    @foreach ($tree as $track => $subjects)
                        <div class="tp-tree" data-tree="{{ $track }}" @if ($track !== $selTrack) hidden @endif>
                            @foreach ($subjects as $s)
                                <details class="tp-subj">
                                    <summary>
                                        <label class="tp-check" data-stop><input type="checkbox" data-subject="{{ $track }}-{{ $s['id'] }}"><span></span></label>
                                        <strong>{{ __($s['name']) }}</strong>
                                        <small>{{ __(':n questions', ['n' => num($s['total'])]) }}</small>
                                        {!! icon('chevron-down', 'icon caret') !!}
                                    </summary>
                                    <div class="tp-topics">
                                        @foreach ($s['topics'] as $topic => $n)
                                            <label class="tp-topic">
                                                <input type="checkbox" name="sel[]" value="{{ $s['id'] }}|{{ $topic }}" data-n="{{ $n }}" data-parent="{{ $track }}-{{ $s['id'] }}" @checked(in_array($s['id'].'|'.$topic, old('sel', []), true))>
                                                <span class="box"></span>
                                                <span class="t">{{ $topic !== '' ? $topic : __('General') }}</span>
                                                <b>{{ num($n) }}</b>
                                            </label>
                                        @endforeach
                                    </div>
                                </details>
                            @endforeach
                        </div>
                    @endforeach
                </div>

                <div class="tp-step">
                    <h2><span>{{ num(3) }}</span> {{ __('Settings') }}</h2>
                    <div class="tp-sets">
                        <div class="tp-range">
                            <label for="tp-count">{{ __('Number of questions') }} <b data-count-out>{{ num(old('count', 20)) }}</b></label>
                            <input type="range" id="tp-count" name="count" min="5" max="100" step="5" value="{{ old('count', 20) }}">
                            <small data-avail></small>
                        </div>
                        <div class="tp-range">
                            <label for="tp-min">{{ __('Time') }} <b><span data-min-out>{{ num(old('minutes', 20)) }}</span> {{ __('min') }}</b></label>
                            <input type="range" id="tp-min" name="minutes" min="2" max="120" step="1" value="{{ old('minutes', 20) }}">
                            <small>{{ __('About one minute per question is a good pace.') }}</small>
                        </div>
                        <div class="tp-field">
                            <label for="tp-neg">{{ __('Negative marking') }}</label>
                            <select id="tp-neg" name="negative" class="select">
                                @foreach (['0' => __('No negative marking'), '0.25' => __('-:n for each wrong answer', ['n' => num(0.25)]), '0.5' => __('-:n for each wrong answer', ['n' => num(0.5)])] as $v => $l)
                                    <option value="{{ $v }}" @selected(old('negative', '0.25') === $v)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="tp-field">
                            <span class="lbl">{{ __('Question order') }}</span>
                            <div class="tp-seg">
                                <label><input type="radio" name="order" value="random" @checked(old('order', 'random') === 'random')><span>{{ __('Random') }}</span></label>
                                <label><input type="radio" name="order" value="sequential" @checked(old('order') === 'sequential')><span>{{ __('In order') }}</span></label>
                            </div>
                        </div>
                    </div>
                    <div class="tp-modes">
                        <label class="tp-mode">
                            <input type="radio" name="mode" value="practice" @checked(old('mode', 'practice') === 'practice')>
                            <span class="ic">{!! icon('lightbulb') !!}</span>
                            <span><strong>{{ __('Practice mode') }}</strong><small>{{ __('See the right answer and explanation after each question.') }}</small></span>
                        </label>
                        <label class="tp-mode">
                            <input type="radio" name="mode" value="exam" @checked(old('mode') === 'exam')>
                            <span class="ic">{!! icon('timer') !!}</span>
                            <span><strong>{{ __('Exam mode') }}</strong><small>{{ __('Timed like a real exam. Answers and score at the end.') }}</small></span>
                        </label>
                    </div>
                </div>
            </div>

            <aside class="tp-side">
                <div class="tp-sum">
                    <h3>{{ __('Your practice set') }}</h3>
                    <ul>
                        <li><span>{{ __('Track') }}</span><b data-s-track></b></li>
                        <li><span>{{ __('Topics') }}</span><b data-s-topics></b></li>
                        <li><span>{{ __('Questions') }}</span><b data-s-count></b></li>
                        <li><span>{{ __('Time') }}</span><b data-s-time></b></li>
                    </ul>
                    @auth
                        <button type="submit" class="tbtn tbtn-purple tp-go">{!! icon('play') !!} {{ __('Start practice') }}</button>
                    @else
                        <button type="submit" class="tbtn tbtn-purple tp-go">{!! icon('log-in') !!} {{ __('Log in to start') }}</button>
                        <p class="tp-note">{{ __('Free account. Your scores and weak topics are saved.') }}</p>
                    @endauth
                </div>
                @if ($recent->isNotEmpty())
                    <div class="tp-recent">
                        <h3>{{ __('Recent practice') }}</h3>
                        @foreach ($recent as $p)
                            @php $at = $p->exam?->attempts->sortByDesc('id')->first(); @endphp
                            @if ($at)
                                <a href="{{ $at->status === 'in_progress' ? route('exams.take', $at->token) : route('exams.result', $at->attempt_code) }}">
                                    <span><strong>{{ __(\App\Models\PracticeSession::MODES[$p->mode] ?? 'Practice mode') }}</strong><small>{{ local_date($p->created_at, 'd M, h:i A') }} · {{ __(':n questions', ['n' => num(count($p->question_ids ?? []))]) }}</small></span>
                                    <b>{{ $at->status === 'in_progress' ? __('Continue') : num((float) $at->final_marks).'/'.num((float) $at->total_marks) }}</b>
                                </a>
                            @endif
                        @endforeach
                    </div>
                @endif
            </aside>
        </form>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var form = document.getElementById('practice-form');
    if (!form) return;
    var bn = {{ is_bn() ? 'true' : 'false' }};
    var T = { all: @json(__('Whole track')), n: @json(__(':n selected')), q: @json(__(':n questions')), min: @json(__(':n min')), avail: @json(__(':n questions available')) };
    var digits = function (v) { v = String(v); return bn ? v.replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : v; };
    var fill = function (s, n) { return s.split(':n').join(digits(n)); };
    var count = document.getElementById('tp-count'), mins = document.getElementById('tp-min');
    var minsTouched = false;

    function track() { var r = form.querySelector('input[name=track]:checked'); return r ? r.value : ''; }
    function tree() { return form.querySelector('[data-tree="' + track() + '"]'); }
    function update() {
        var t = track();
        form.querySelectorAll('[data-tree]').forEach(function (el) {
            var on = el.dataset.tree === t;
            el.hidden = !on;
            el.querySelectorAll('input[name="sel[]"]').forEach(function (i) { i.disabled = !on; });
        });
        var box = tree(), avail = 0, picked = 0;
        if (box) {
            var ticks = box.querySelectorAll('input[name="sel[]"]:checked');
            picked = ticks.length;
            (picked ? ticks : box.querySelectorAll('input[name="sel[]"]')).forEach(function (i) { avail += parseInt(i.dataset.n, 10) || 0; });
            box.querySelectorAll('[data-subject]').forEach(function (s) {
                var kids = box.querySelectorAll('[data-parent="' + s.dataset.subject + '"]');
                var on = Array.prototype.filter.call(kids, function (k) { return k.checked; }).length;
                s.checked = on > 0 && on === kids.length;
                s.indeterminate = on > 0 && on < kids.length;
            });
        }
        var max = Math.max(5, Math.min(100, Math.ceil(avail / 5) * 5));
        count.max = max;
        if (parseInt(count.value, 10) > max) count.value = max;
        var c = Math.min(parseInt(count.value, 10), avail || 0);
        if (!minsTouched) mins.value = Math.max(2, Math.min(120, parseInt(count.value, 10)));
        form.querySelector('[data-count-out]').textContent = digits(count.value);
        form.querySelector('[data-min-out]').textContent = digits(mins.value);
        form.querySelector('[data-avail]').textContent = fill(T.avail, avail);
        var tl = form.querySelector('input[name=track]:checked');
        form.querySelector('[data-s-track]').textContent = tl ? tl.closest('label').querySelector('strong').textContent : '';
        form.querySelector('[data-s-topics]').textContent = picked ? fill(T.n, picked) : T.all;
        form.querySelector('[data-s-count]').textContent = fill(T.q, c);
        form.querySelector('[data-s-time]').textContent = fill(T.min, mins.value);
    }
    form.addEventListener('change', function (e) {
        var t = e.target;
        if (t.dataset.subject) {
            tree().querySelectorAll('[data-parent="' + t.dataset.subject + '"]').forEach(function (k) { k.checked = t.checked; });
        }
        update();
    });
    // A tick box inside <summary>: toggle it without opening or closing the subject.
    form.querySelectorAll('[data-stop]').forEach(function (l) {
        l.addEventListener('click', function (e) {
            e.preventDefault();
            var i = l.querySelector('input');
            i.checked = !i.checked;
            i.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });
    count.addEventListener('input', update);
    mins.addEventListener('input', function () { minsTouched = true; update(); });
    form.querySelector('[data-all]').addEventListener('click', function () { tree().querySelectorAll('input[name="sel[]"]').forEach(function (i) { i.checked = true; }); update(); });
    form.querySelector('[data-none]').addEventListener('click', function () { tree().querySelectorAll('input[type=checkbox]').forEach(function (i) { i.checked = false; }); update(); });
    update();
})();
</script>
@endpush
