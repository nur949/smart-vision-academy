<!doctype html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo e($exam->title); ?> | <?php echo e(setting('site_name', 'Smart Vision Academy')); ?></title>
    <?php if(icon_url()): ?><link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>"><?php else: ?><link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Anek+Bangla:wght@400;500;600;700&family=Baloo+Da+2:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/quiz.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/quiz.css'))); ?>">
</head>
<?php
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $total = $questions->count();
    $limit = (int) $exam->tab_switch_limit;
    $instant = $exam->instantFeedback();
    $answeredCount = $answers->filter(fn ($a) => $a->selected_option !== null || trim((string) $a->answer_text) !== '')->count();
    $examNeg = (float) $exam->negative_mark;
?>
<body class="qz-body <?php echo e(is_bn() ? 'lang-bn' : ''); ?>">
<header class="qz-top">
    <div class="qz-wrap qz-top-in">
        <div class="qz-title">
            <strong><?php echo e($exam->title); ?></strong>
            <small><?php echo e($attempt->candidateName()); ?> · <?php echo e(__('Attempt :code', ['code' => $attempt->attempt_code])); ?></small>
        </div>
        <div class="qz-top-r">
            <span class="qz-count"><small><?php echo e(__('Answered')); ?></small><b><span data-answered><?php echo e(num($answeredCount)); ?></span>/<?php echo e(num($total)); ?></b></span>
            <span class="qz-timer" data-timer data-seconds="<?php echo e((int) $attempt->secondsLeft()); ?>" aria-live="polite">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2 2M9 2h6"/></svg>
                <span>--:--</span>
            </span>
        </div>
    </div>
    <div class="qz-progress"><span data-progress style="width:<?php echo e($total ? round($answeredCount / $total * 100) : 0); ?>%"></span></div>
</header>

<form method="POST" action="<?php echo e(route('exams.submit', $attempt->token)); ?>" enctype="multipart/form-data" id="exam-form"
      data-save-url="<?php echo e(route('exams.answer', $attempt->token)); ?>" data-tab-url="<?php echo e(route('exams.tab', $attempt->token)); ?>"
      data-limit="<?php echo e($limit); ?>" data-switches="<?php echo e((int) $attempt->tab_switches); ?>" data-instant="<?php echo e($instant ? 1 : 0); ?>" data-bn="<?php echo e(is_bn() ? 1 : 0); ?>">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="reason" value="manual" data-reason>
    <div class="qz-wrap qz-shell">
        <div class="qz-main">
            <?php if($limit > 0 && ! $instant): ?>
                <div class="qz-warn" role="note">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17.5v.01"/></svg>
                    <div>
                        <strong><?php echo e(__('Stay on this screen during the exam')); ?></strong>
                        <span><?php echo e(__('Leaving this tab or app counts as a switch. After :n switches your answers are submitted automatically.', ['n' => num($limit)])); ?></span>
                    </div>
                    <b class="qz-warn-n"><span data-switch-count><?php echo e(num((int) $attempt->tab_switches)); ?></span>/<?php echo e(num($limit)); ?></b>
                </div>
            <?php elseif($instant): ?>
                <div class="qz-warn qz-info" role="note">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/></svg>
                    <div><strong><?php echo e(__('Practice mode')); ?></strong><span><?php echo e(__('Pick an option to see the right answer and the explanation at once.')); ?></span></div>
                </div>
            <?php endif; ?>

            <div class="qz-tools">
                <div class="qz-toggle" role="group" aria-label="<?php echo e(__('View mode')); ?>">
                    <button type="button" class="active" data-view="all"><?php echo e(__('All questions')); ?></button>
                    <button type="button" data-view="one"><?php echo e(__('One at a time')); ?></button>
                </div>
                <span class="qz-save" data-save-state><?php echo e(__('Answers save automatically.')); ?></span>
            </div>

            <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $a = $answers->get($q->id);
                    $perm = $attempt->option_orders[$q->id] ?? array_keys($q->options ?? []);
                    $marks = (float) ($q->pivot->marks ?? $q->marks);
                    $pen = $q->penalty !== null ? (float) $q->penalty : $examNeg;
                    $locked = $instant && $a && $a->selected_option !== null;
                ?>
                <article class="qz-q <?php echo e($locked ? 'locked' : ''); ?>" id="q<?php echo e($i + 1); ?>" data-q="<?php echo e($q->id); ?>" data-index="<?php echo e($i); ?>">
                    <div class="qz-q-head">
                        <span class="qz-q-no"><?php echo e(__('Question :n', ['n' => num($i + 1)])); ?></span>
                        <span class="qz-chip mark"><?php echo e(__(':n marks', ['n' => num($marks)])); ?></span>
                        <?php if($q->isMcq() && $pen > 0): ?><span class="qz-chip pen"><?php echo e(__('Negative -:n', ['n' => num($pen)])); ?></span><?php endif; ?>
                    </div>
                    <div class="qz-q-text"><?php echo e($q->question); ?></div>
                    <?php if($q->image): ?><img src="<?php echo e(media($q->image)); ?>" alt="<?php echo e(__('Question :n', ['n' => num($i + 1)])); ?>" class="qz-q-img"><?php endif; ?>
                    <?php if($q->isMcq()): ?>
                        <div class="qz-opts" role="radiogroup">
                            <?php $__currentLoopData = $perm; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pos => $orig): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php
                                    $chosen = $a && $a->selected_option !== null && (int) $a->selected_option === (int) $orig;
                                    $state = $locked ? ((int) $q->correct_option === (int) $orig ? 'right' : ($chosen ? 'wrong' : '')) : '';
                                ?>
                                <label class="qz-opt <?php echo e($state); ?>" data-orig="<?php echo e($orig); ?>">
                                    <input type="radio" name="opt[<?php echo e($q->id); ?>]" value="<?php echo e($orig); ?>" <?php if($chosen): echo 'checked'; endif; ?> <?php if($locked): echo 'disabled'; endif; ?>>
                                    <span class="l"><?php echo e($L[$pos] ?? $pos + 1); ?></span>
                                    <span class="t"><?php echo e($q->options[$orig] ?? ''); ?></span>
                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <div class="qz-explain" data-explain <?php if (! ($locked && $q->explanation)): ?> hidden <?php endif; ?>><?php if($locked): ?><?php echo e($q->explanation); ?><?php endif; ?></div>
                        <?php if (! ($instant)): ?><button type="button" class="qz-clear" data-clear="<?php echo e($q->id); ?>"><?php echo e(__('Clear answer')); ?></button><?php endif; ?>
                    <?php else: ?>
                        <textarea class="qz-text" name="txt[<?php echo e($q->id); ?>]" rows="7" data-text="<?php echo e($q->id); ?>" placeholder="<?php echo e(__('Write your answer here. Bangla or English.')); ?>"><?php echo e($a?->answer_text); ?></textarea>
                        <label class="qz-file"><?php echo e(__('Or upload a photo or PDF of your written answer (optional)')); ?><input type="file" name="file[<?php echo e($q->id); ?>]" accept="image/*,application/pdf"></label>
                    <?php endif; ?>
                </article>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

            <div class="qz-pager" data-pager hidden>
                <button type="button" class="qz-btn ghost" data-prev><?php echo e(__('Previous')); ?></button>
                <span data-pos></span>
                <button type="button" class="qz-btn dark" data-next><?php echo e(__('Next')); ?></button>
            </div>

            <button type="button" class="qz-btn red block" data-open-confirm><?php echo e(__('Submit answers')); ?></button>
        </div>

        <aside class="qz-side">
            <div class="qz-side-head"><strong><?php echo e(__('Question map')); ?></strong><small><?php echo e(__(':a of :t answered', ['a' => num($answeredCount), 't' => num($total)])); ?></small></div>
            <div class="qz-pal">
                <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $a = $answers->get($q->id); $done = $a && ($a->selected_option !== null || trim((string) $a->answer_text) !== ''); ?>
                    <a href="#q<?php echo e($i + 1); ?>" data-pal="<?php echo e($q->id); ?>" data-goto="<?php echo e($i); ?>" class="<?php echo e($done ? 'answered' : ''); ?>"><?php echo e(num($i + 1)); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="qz-legend"><span class="a"><?php echo e(__('Answered')); ?></span><span><?php echo e(__('Not answered')); ?></span></div>
            <button type="button" class="qz-btn red block" data-open-confirm><?php echo e(__('Submit now')); ?></button>
        </aside>
    </div>

    <div class="qz-modal" data-confirm hidden role="dialog" aria-modal="true" aria-labelledby="qz-confirm-t">
        <div class="qz-modal-box">
            <h2 id="qz-confirm-t"><?php echo e(__('Submit your answers?')); ?></h2>
            <p data-confirm-text></p>
            <div class="qz-modal-stats">
                <div><b data-c-ans></b><small><?php echo e(__('Answered')); ?></small></div>
                <div><b data-c-skip></b><small><?php echo e(__('Not answered')); ?></small></div>
                <div><b data-c-time></b><small><?php echo e(__('Time left')); ?></small></div>
            </div>
            <div class="qz-modal-act">
                <button type="button" class="qz-btn ghost" data-close-confirm><?php echo e(__('Keep answering')); ?></button>
                <button type="submit" class="qz-btn red" data-submit><?php echo e(__('Yes, submit')); ?></button>
            </div>
        </div>
    </div>

    <div class="qz-modal" data-tabwarn hidden role="alertdialog" aria-modal="true" aria-labelledby="qz-tab-t">
        <div class="qz-modal-box warn">
            <h2 id="qz-tab-t"><?php echo e(__('You left the exam screen')); ?></h2>
            <p data-tabwarn-text></p>
            <div class="qz-modal-act"><button type="button" class="qz-btn dark" data-close-tabwarn><?php echo e(__('Back to the exam')); ?></button></div>
        </div>
    </div>
</form>

<script nonce="<?php echo e($cspNonce ?? ''); ?>">
(function () {
    var form = document.getElementById('exam-form');
    var csrf = document.querySelector('meta[name=csrf-token]').content;
    var bn = form.dataset.bn === '1';
    var instant = form.dataset.instant === '1';
    var limit = parseInt(form.dataset.limit, 10) || 0;
    var T = {
        saving: <?php echo json_encode(__('Saving...'), 15, 512) ?>, saved: <?php echo json_encode(__('Saved'), 15, 512) ?>, fail: <?php echo json_encode(__('Could not save. Your answers will still be sent on submit.'), 15, 512) ?>,
        offline: <?php echo json_encode(__('Offline. Answers will be sent when you submit.'), 15, 512) ?>, timeup: <?php echo json_encode(__('Time is up. Submitting...'), 15, 512) ?>,
        some: <?php echo json_encode(__('You answered :a of :t questions. Unanswered questions get no marks.'), 15, 512) ?>, all: <?php echo json_encode(__('You answered every question. Submit when you are ready.'), 15, 512) ?>,
        warn: <?php echo json_encode(__('This is switch :n of :l. At :l switches the exam is submitted automatically.'), 15, 512) ?>, closing: <?php echo json_encode(__('Switch limit reached. Submitting your answers...'), 15, 512) ?>,
        of: <?php echo json_encode(__(':a of :t'), 15, 512) ?>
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
        var sm = document.querySelector('.qz-side-head small'); if (sm) sm.textContent = fill(<?php echo json_encode(__(':a of :t answered'), 15, 512) ?>, { a: n, t: total });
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
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/exams/take.blade.php ENDPATH**/ ?>