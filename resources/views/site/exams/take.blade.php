<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $exam->title }} | {{ setting('site_name', 'Smart Vision Academy') }}</title>
    @if (icon_url())<link rel="icon" type="image/png" href="{{ icon_url() }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/quiz.css') }}?v={{ filemtime(public_path('assets/site/quiz.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/ph-student.css') }}?v={{ filemtime(public_path('assets/site/ph-student.css')) }}">
</head>
@php
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $total = $questions->count();
    $limit = (int) $exam->tab_switch_limit;
    $instant = $exam->instantFeedback();
    $answeredCount = $answers->filter(fn ($a) => $a->selected_option !== null || trim((string) $a->answer_text) !== '')->count();
    $examNeg = (float) $exam->negative_mark;
@endphp
<body class="qz-body {{ is_bn() ? 'lang-bn' : '' }}">
<header class="qz-top">
    <div class="qz-wrap qz-top-in">
        <div class="qz-title">
            <strong>{{ $exam->title }}</strong>
            <small>{{ $attempt->candidateName() }} · {{ __('Attempt :code', ['code' => $attempt->attempt_code]) }}</small>
        </div>
        <div class="qz-top-r">
            <span class="qz-count"><small>{{ __('Answered') }}</small><b><span data-answered>{{ num($answeredCount) }}</span>/{{ num($total) }}</b></span>
            <span class="qz-timer" data-timer data-seconds="{{ (int) $attempt->secondsLeft() }}" aria-live="polite">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg>
                <span>--:--</span>
            </span>
        </div>
    </div>
    <div class="qz-progress"><span data-progress style="width:{{ $total ? round($answeredCount / $total * 100) : 0 }}%"></span></div>
</header>

<form method="POST" action="{{ route('exams.submit', $attempt->token) }}" enctype="multipart/form-data" id="exam-form"
      data-save-url="{{ route('exams.answer', $attempt->token) }}" data-tab-url="{{ route('exams.tab', $attempt->token) }}"
      data-limit="{{ $limit }}" data-switches="{{ (int) $attempt->tab_switches }}" data-instant="{{ $instant ? 1 : 0 }}" data-bn="{{ is_bn() ? 1 : 0 }}">
    @csrf
    <input type="hidden" name="reason" value="manual" data-reason>
    <div class="qz-wrap qz-shell">
        <div class="qz-main">
            @if ($limit > 0 && ! $instant)
                <div class="qz-warn" role="note">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17.5v.01"/></svg>
                    <div>
                        <strong>{{ __('Stay on this screen during the exam') }}</strong>
                        <span>{{ __('Leaving this tab or app counts as a switch. After :n switches your answers are submitted automatically.', ['n' => num($limit)]) }}</span>
                    </div>
                    <b class="qz-warn-n"><span data-switch-count>{{ num((int) $attempt->tab_switches) }}</span>/{{ num($limit) }}</b>
                </div>
            @elseif ($instant)
                <div class="qz-warn qz-info" role="note">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/></svg>
                    <div><strong>{{ __('Practice mode') }}</strong><span>{{ __('Pick an option to see the right answer and the explanation at once.') }}</span></div>
                </div>
            @endif

            <div class="qz-tools">
                <div class="qz-toggle" role="group" aria-label="{{ __('View mode') }}">
                    <button type="button" class="active" data-view="all">{{ __('All questions') }}</button>
                    <button type="button" data-view="one">{{ __('One at a time') }}</button>
                </div>
                <span class="qz-save" data-save-state>{{ __('Answers save automatically.') }}</span>
            </div>

            @foreach ($questions as $i => $q)
                @php
                    $a = $answers->get($q->id);
                    $perm = $attempt->option_orders[$q->id] ?? array_keys($q->options ?? []);
                    $marks = (float) ($q->pivot->marks ?? $q->marks);
                    $pen = $q->penalty !== null ? (float) $q->penalty : $examNeg;
                    $locked = $instant && $a && $a->selected_option !== null;
                @endphp
                <article class="qz-q {{ $locked ? 'locked' : '' }}" id="q{{ $i + 1 }}" data-q="{{ $q->id }}" data-index="{{ $i }}">
                    <div class="qz-q-head">
                        <span class="qz-q-no">{{ __('Question :n', ['n' => num($i + 1)]) }}</span>
                        <span class="qz-chip mark">{{ __(':n marks', ['n' => num($marks)]) }}</span>
                        @if ($q->isMcq() && $pen > 0)<span class="qz-chip pen">{{ __('Negative -:n', ['n' => num($pen)]) }}</span>@endif
                    </div>
                    <div class="qz-q-text">{{ $q->question }}</div>
                    @if ($q->image)<img src="{{ media($q->image) }}" alt="{{ __('Question :n', ['n' => num($i + 1)]) }}" class="qz-q-img">@endif
                    @if ($q->isMcq())
                        <div class="qz-opts" role="radiogroup">
                            @foreach ($perm as $pos => $orig)
                                @php
                                    $chosen = $a && $a->selected_option !== null && (int) $a->selected_option === (int) $orig;
                                    $state = $locked ? ((int) $q->correct_option === (int) $orig ? 'right' : ($chosen ? 'wrong' : '')) : '';
                                @endphp
                                <label class="qz-opt {{ $state }}" data-orig="{{ $orig }}">
                                    <input type="radio" name="opt[{{ $q->id }}]" value="{{ $orig }}" @checked($chosen) @disabled($locked)>
                                    <span class="l">{{ $L[$pos] ?? $pos + 1 }}</span>
                                    <span class="t">{{ $q->options[$orig] ?? '' }}</span>
                                </label>
                            @endforeach
                        </div>
                        <div class="qz-explain" data-explain @unless ($locked && $q->explanation) hidden @endunless>@if ($locked){{ $q->explanation }}@endif</div>
                        @unless ($instant)<button type="button" class="qz-clear" data-clear="{{ $q->id }}">{{ __('Clear answer') }}</button>@endunless
                    @else
                        <textarea class="qz-text" name="txt[{{ $q->id }}]" rows="7" data-text="{{ $q->id }}" placeholder="{{ __('Write your answer here. Bangla or English.') }}">{{ $a?->answer_text }}</textarea>
                        @if ($exam->allow_written_upload)
                            <label class="qz-file">{{ __('Or upload a photo or PDF of your written answer (optional)') }}<input type="file" name="file[{{ $q->id }}]" accept="image/*,application/pdf"></label>
                        @endif
                    @endif
                </article>
            @endforeach

            <div class="qz-pager" data-pager hidden>
                <button type="button" class="qz-btn ghost" data-prev>{{ __('Previous') }}</button>
                <span data-pos></span>
                <button type="button" class="qz-btn dark" data-next>{{ __('Next') }}</button>
            </div>

            <button type="button" class="qz-btn red block" data-open-confirm>{{ __('Submit answers') }}</button>
        </div>

        <aside class="qz-side">
            <div class="qz-side-head"><strong>{{ __('Question map') }}</strong><small>{{ __(':a of :t answered', ['a' => num($answeredCount), 't' => num($total)]) }}</small></div>
            <div class="qz-pal">
                @foreach ($questions as $i => $q)
                    @php $a = $answers->get($q->id); $done = $a && ($a->selected_option !== null || trim((string) $a->answer_text) !== ''); @endphp
                    <a href="#q{{ $i + 1 }}" data-pal="{{ $q->id }}" data-goto="{{ $i }}" class="{{ $done ? 'answered' : '' }}">{{ num($i + 1) }}</a>
                @endforeach
            </div>
            <div class="qz-legend"><span class="a">{{ __('Answered') }}</span><span>{{ __('Not answered') }}</span></div>
            <button type="button" class="qz-btn red block" data-open-confirm>{{ __('Submit now') }}</button>
        </aside>
    </div>

    <div class="qz-modal" data-confirm hidden role="dialog" aria-modal="true" aria-labelledby="qz-confirm-t">
        <div class="qz-modal-box">
            <h2 id="qz-confirm-t">{{ __('Submit your answers?') }}</h2>
            <p data-confirm-text></p>
            <div class="qz-modal-stats">
                <div><b data-c-ans></b><small>{{ __('Answered') }}</small></div>
                <div><b data-c-skip></b><small>{{ __('Not answered') }}</small></div>
                <div><b data-c-time></b><small>{{ __('Time left') }}</small></div>
            </div>
            <div class="qz-modal-act">
                <button type="button" class="qz-btn ghost" data-close-confirm>{{ __('Keep answering') }}</button>
                <button type="submit" class="qz-btn red" data-submit>{{ __('Yes, submit') }}</button>
            </div>
        </div>
    </div>

    <div class="qz-modal" data-tabwarn hidden role="alertdialog" aria-modal="true" aria-labelledby="qz-tab-t">
        <div class="qz-modal-box warn">
            <h2 id="qz-tab-t">{{ __('You left the exam screen') }}</h2>
            <p data-tabwarn-text></p>
            <div class="qz-modal-act"><button type="button" class="qz-btn dark" data-close-tabwarn>{{ __('Back to the exam') }}</button></div>
        </div>
    </div>
</form>

<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var form = document.getElementById('exam-form');
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var bn = form.dataset.bn === '1';
    var instant = form.dataset.instant === '1';
    var limit = parseInt(form.dataset.limit, 10) || 0;
    var T = {
        saving: @json(__('Saving...')), saved: @json(__('Saved')), fail: @json(__('Could not save. Your answers will still be sent on submit.')),
        offline: @json(__('Offline. Answers will be sent when you submit.')), timeup: @json(__('Time is up. Submitting...')),
        some: @json(__('You answered :a of :t questions. Unanswered questions get no marks.')), all: @json(__('You answered every question. Submit when you are ready.')),
        warn: @json(__('This is switch :n of :l. At :l switches the exam is submitted automatically.')), closing: @json(__('Switch limit reached. Submitting your answers...')),
        of: @json(__(':a of :t'))
    };
    var digits = function (v) { v = String(v); return bn ? v.replace(/[0-9]/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; }) : v; };
    var fill = function (s, o) { Object.keys(o).forEach(function (k) { s = s.split(':' + k).join(digits(o[k])); }); return s; };

    var state = document.querySelector('[data-save-state]');
    var timerEl = document.querySelector('[data-timer]');
    var end = Date.now() + parseInt(timerEl.dataset.seconds, 10) * 1000;
    var submitting = false;
    var cards = Array.prototype.slice.call(document.querySelectorAll('[data-q]'));
    var total = cards.length;

    function secsLeft() { return Math.max(0, Math.round((end - Date.now()) / 1000)); }
    function fmt(s) { var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60; return digits((h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(x).padStart(2, '0')); }
    function finish(reason) { if (submitting) return; submitting = true; document.querySelector('[data-reason]').value = reason; form.submit(); }
    function tick() {
        var s = secsLeft();
        timerEl.querySelector('span').textContent = fmt(s);
        timerEl.classList.toggle('warn', s <= 300 && s > 60);
        timerEl.classList.toggle('danger', s <= 60);
        if (s <= 0) { state.textContent = T.timeup; finish('time'); }
    }
    tick(); setInterval(tick, 1000);

    function answered() { return document.querySelectorAll('.qz-pal a.answered').length; }
    function refreshCount() {
        var n = answered();
        document.querySelector('[data-answered]').textContent = digits(n);
        document.querySelector('[data-progress]').style.width = (total ? Math.round(n / total * 100) : 0) + '%';
        var sm = document.querySelector('.qz-side-head small'); if (sm) sm.textContent = fill(@json(__(':a of :t answered')), { a: n, t: total });
    }
    function mark(qid, done) { var p = document.querySelector('[data-pal="' + qid + '"]'); if (p) p.classList.toggle('answered', done); refreshCount(); }

    function post(url, body) {
        return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(body || {}) })
            .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); });
    }
    function save(body, card) {
        state.textContent = T.saving;
        return post(form.dataset.saveUrl, body).then(function (res) {
            if (res.d && res.d.closed) { finish('time'); return; }
            state.textContent = res.ok ? T.saved + ' ' + digits(new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })) : T.fail;
            if (res.d && typeof res.d.left === 'number') end = Date.now() + res.d.left * 1000;
            if (instant && card && res.d && typeof res.d.correct === 'number') reveal(card, res.d.correct, body.option, res.d.explanation);
        }).catch(function () { state.textContent = T.offline; });
    }
    function reveal(card, correct, chosen, explanation) {
        card.classList.add('locked');
        card.querySelectorAll('.qz-opt').forEach(function (o) {
            var orig = parseInt(o.dataset.orig, 10);
            o.classList.toggle('right', orig === correct);
            o.classList.toggle('wrong', orig === chosen && orig !== correct);
            o.querySelector('input').disabled = true;
        });
        var ex = card.querySelector('[data-explain]');
        if (ex && explanation) { ex.textContent = explanation; ex.hidden = false; }
    }

    form.addEventListener('change', function (e) {
        var t = e.target;
        if (t.type === 'radio' && t.name.indexOf('opt[') === 0) {
            var qid = t.name.match(/\d+/)[0];
            mark(qid, true);
            save({ question_id: parseInt(qid, 10), option: parseInt(t.value, 10) }, t.closest('[data-q]'));
        }
    });
    document.querySelectorAll('[data-clear]').forEach(function (b) {
        b.addEventListener('click', function () {
            var qid = b.dataset.clear;
            document.querySelectorAll('input[name="opt[' + qid + ']"]').forEach(function (r) { r.checked = false; });
            mark(qid, false);
            save({ question_id: parseInt(qid, 10), option: null });
        });
    });
    var timers = {};
    document.querySelectorAll('[data-text]').forEach(function (ta) {
        ta.addEventListener('input', function () {
            var qid = ta.dataset.text;
            mark(qid, ta.value.trim() !== '');
            clearTimeout(timers[qid]);
            timers[qid] = setTimeout(function () { save({ question_id: parseInt(qid, 10), text: ta.value }); }, 1200);
        });
    });

    /* All questions or one at a time */
    var view = 'all', cur = 0, pager = document.querySelector('[data-pager]');
    function show(i) {
        cur = Math.max(0, Math.min(total - 1, i));
        cards.forEach(function (c, k) { c.hidden = view === 'one' && k !== cur; });
        pager.hidden = view !== 'one';
        document.querySelector('[data-pos]').textContent = fill(T.of, { a: cur + 1, t: total });
        document.querySelector('[data-prev]').disabled = cur === 0;
        document.querySelector('[data-next]').disabled = cur === total - 1;
        document.querySelectorAll('.qz-pal a').forEach(function (a, k) { a.classList.toggle('current', view === 'one' && k === cur); });
    }
    document.querySelectorAll('[data-view]').forEach(function (b) {
        b.addEventListener('click', function () {
            view = b.dataset.view;
            document.querySelectorAll('[data-view]').forEach(function (x) { x.classList.toggle('active', x === b); });
            show(cur);
        });
    });
    document.querySelector('[data-prev]').addEventListener('click', function () { show(cur - 1); window.scrollTo({ top: 0, behavior: 'smooth' }); });
    document.querySelector('[data-next]').addEventListener('click', function () { show(cur + 1); window.scrollTo({ top: 0, behavior: 'smooth' }); });
    document.querySelectorAll('[data-goto]').forEach(function (a) {
        a.addEventListener('click', function (e) { if (view === 'one') { e.preventDefault(); show(parseInt(a.dataset.goto, 10)); } });
    });

    /* Confirm before submit */
    var modal = document.querySelector('[data-confirm]');
    document.querySelectorAll('[data-open-confirm]').forEach(function (b) {
        b.addEventListener('click', function () {
            var n = answered();
            document.querySelector('[data-confirm-text]').textContent = n < total ? fill(T.some, { a: n, t: total }) : T.all;
            document.querySelector('[data-c-ans]').textContent = digits(n);
            document.querySelector('[data-c-skip]').textContent = digits(total - n);
            document.querySelector('[data-c-time]').textContent = fmt(secsLeft());
            modal.hidden = false;
        });
    });
    document.querySelector('[data-close-confirm]').addEventListener('click', function () { modal.hidden = true; });
    form.addEventListener('submit', function () { submitting = true; document.querySelectorAll('[data-submit]').forEach(function (b) { b.disabled = true; }); });

    /* Tab switch tracking */
    var warnBox = document.querySelector('[data-tabwarn]');
    document.querySelector('[data-close-tabwarn]').addEventListener('click', function () { warnBox.hidden = true; });
    var away = false;
    function left() {
        if (submitting || away || instant || limit <= 0) return;
        away = true;
        post(form.dataset.tabUrl).then(function (res) {
            var d = res.d || {};
            var c = document.querySelector('[data-switch-count]'); if (c && d.count) c.textContent = digits(d.count);
            if (d.closed) { submitting = true; document.querySelector('[data-tabwarn-text]').textContent = T.closing; warnBox.hidden = false; window.location.href = d.url; return; }
            document.querySelector('[data-tabwarn-text]').textContent = fill(T.warn, { n: d.count, l: d.limit });
            warnBox.hidden = false;
        }).catch(function () {});
    }
    document.addEventListener('visibilitychange', function () { if (document.hidden) left(); else away = false; });

    window.addEventListener('beforeunload', function (e) { if (!submitting) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
</body>
</html>
