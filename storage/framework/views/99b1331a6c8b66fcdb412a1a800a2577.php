<?php $__env->startSection('title', __('Free MCQ practice')); ?>
<?php $__env->startSection('description', __('Build your own MCQ practice set for nursing admission, licensing, midwifery and government jobs. Pick subjects, count, time and negative marking.')); ?>

<?php
    $firstTrack = $tracks->keys()->first();
    $selTrack = old('track', request('track', $firstTrack));
    if (! $tracks->has($selTrack)) { $selTrack = $firstTrack; }
?>

<?php $__env->startSection('content'); ?>
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a><?php echo icon('chevron-right'); ?><span><?php echo e(__('MCQ practice')); ?></span></nav>
        <h1><?php echo e(__('Free MCQ practice')); ?></h1>
        <p><?php echo e(__('Choose your track, subjects and topics. Set the number of questions, time and negative marking, then practise with instant answers or take it like a real exam.')); ?></p>
    </div>
</section>

<section class="tl-body">
    <div class="container">
        <?php if($tracks->isEmpty()): ?>
            <div class="ll-soon tp-empty"><?php echo icon('clipboard-check'); ?><h3><?php echo e(__('Questions are being added')); ?></h3><p><?php echo e(__('The question bank opens soon. Try a free model test meanwhile.')); ?></p><a href="<?php echo e(route('exams.index')); ?>" class="tbtn tbtn-red"><?php echo e(__('Free model tests')); ?></a></div>
        <?php else: ?>
        <form method="POST" action="<?php echo e(route('practice.start')); ?>" class="tp-grid" id="practice-form">
            <?php echo csrf_field(); ?>
            <div class="tp-main">
                <div class="tp-step">
                    <h2><span><?php echo e(num(1)); ?></span> <?php echo e(__('Choose your track')); ?></h2>
                    <div class="tp-tracks">
                        <?php $__currentLoopData = $tracks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label class="tp-track">
                                <input type="radio" name="track" value="<?php echo e($key); ?>" <?php if($selTrack === $key): echo 'checked'; endif; ?>>
                                <span><strong><?php echo e($t['label']); ?></strong><small><?php echo e(__(':n questions', ['n' => num($t['total'])])); ?></small></span>
                            </label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>

                <div class="tp-step">
                    <div class="tp-step-head">
                        <h2><span><?php echo e(num(2)); ?></span> <?php echo e(__('Subjects and topics')); ?></h2>
                        <div class="tp-quick"><button type="button" data-all><?php echo e(__('Select all')); ?></button><button type="button" data-none><?php echo e(__('Clear')); ?></button></div>
                    </div>
                    <p class="tp-hint"><?php echo e(__('Leave everything unticked to practise from the whole track.')); ?></p>
                    <?php $__currentLoopData = $tree; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $track => $subjects): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="tp-tree" data-tree="<?php echo e($track); ?>" <?php if($track !== $selTrack): ?> hidden <?php endif; ?>>
                            <?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <details class="tp-subj">
                                    <summary>
                                        <label class="tp-check" data-stop><input type="checkbox" data-subject="<?php echo e($track); ?>-<?php echo e($s['id']); ?>"><span></span></label>
                                        <strong><?php echo e($s['name']); ?></strong>
                                        <small><?php echo e(__(':n questions', ['n' => num($s['total'])])); ?></small>
                                        <?php echo icon('chevron-down', 'icon caret'); ?>

                                    </summary>
                                    <div class="tp-topics">
                                        <?php $__currentLoopData = $s['topics']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $topic => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                            <label class="tp-topic">
                                                <input type="checkbox" name="sel[]" value="<?php echo e($s['id']); ?>|<?php echo e($topic); ?>" data-n="<?php echo e($n); ?>" data-parent="<?php echo e($track); ?>-<?php echo e($s['id']); ?>" <?php if(in_array($s['id'].'|'.$topic, old('sel', []), true)): echo 'checked'; endif; ?>>
                                                <span class="box"></span>
                                                <span class="t"><?php echo e($topic !== '' ? $topic : __('General')); ?></span>
                                                <b><?php echo e(num($n)); ?></b>
                                            </label>
                                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                </details>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>

                <div class="tp-step">
                    <h2><span><?php echo e(num(3)); ?></span> <?php echo e(__('Settings')); ?></h2>
                    <div class="tp-sets">
                        <div class="tp-range">
                            <label for="tp-count"><?php echo e(__('Number of questions')); ?> <b data-count-out><?php echo e(num(old('count', 20))); ?></b></label>
                            <input type="range" id="tp-count" name="count" min="5" max="100" step="5" value="<?php echo e(old('count', 20)); ?>">
                            <small data-avail></small>
                        </div>
                        <div class="tp-range">
                            <label for="tp-min"><?php echo e(__('Time')); ?> <b><span data-min-out><?php echo e(num(old('minutes', 20))); ?></span> <?php echo e(__('min')); ?></b></label>
                            <input type="range" id="tp-min" name="minutes" min="2" max="120" step="1" value="<?php echo e(old('minutes', 20)); ?>">
                            <small><?php echo e(__('About one minute per question is a good pace.')); ?></small>
                        </div>
                        <div class="tp-field">
                            <label for="tp-neg"><?php echo e(__('Negative marking')); ?></label>
                            <select id="tp-neg" name="negative" class="select">
                                <?php $__currentLoopData = ['0' => __('No negative marking'), '0.25' => __('-:n for each wrong answer', ['n' => num(0.25)]), '0.5' => __('-:n for each wrong answer', ['n' => num(0.5)])]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <option value="<?php echo e($v); ?>" <?php if(old('negative', '0.25') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </select>
                        </div>
                        <div class="tp-field">
                            <span class="lbl"><?php echo e(__('Question order')); ?></span>
                            <div class="tp-seg">
                                <label><input type="radio" name="order" value="random" <?php if(old('order', 'random') === 'random'): echo 'checked'; endif; ?>><span><?php echo e(__('Random')); ?></span></label>
                                <label><input type="radio" name="order" value="sequential" <?php if(old('order') === 'sequential'): echo 'checked'; endif; ?>><span><?php echo e(__('In order')); ?></span></label>
                            </div>
                        </div>
                    </div>
                    <div class="tp-modes">
                        <label class="tp-mode">
                            <input type="radio" name="mode" value="practice" <?php if(old('mode', 'practice') === 'practice'): echo 'checked'; endif; ?>>
                            <span class="ic"><?php echo icon('lightbulb'); ?></span>
                            <span><strong><?php echo e(__('Practice mode')); ?></strong><small><?php echo e(__('See the right answer and explanation after each question.')); ?></small></span>
                        </label>
                        <label class="tp-mode">
                            <input type="radio" name="mode" value="exam" <?php if(old('mode') === 'exam'): echo 'checked'; endif; ?>>
                            <span class="ic"><?php echo icon('timer'); ?></span>
                            <span><strong><?php echo e(__('Exam mode')); ?></strong><small><?php echo e(__('Timed like a real exam. Answers and score at the end.')); ?></small></span>
                        </label>
                    </div>
                </div>
            </div>

            <aside class="tp-side">
                <div class="tp-sum">
                    <h3><?php echo e(__('Your practice set')); ?></h3>
                    <ul>
                        <li><span><?php echo e(__('Track')); ?></span><b data-s-track></b></li>
                        <li><span><?php echo e(__('Topics')); ?></span><b data-s-topics></b></li>
                        <li><span><?php echo e(__('Questions')); ?></span><b data-s-count></b></li>
                        <li><span><?php echo e(__('Time')); ?></span><b data-s-time></b></li>
                    </ul>
                    <?php if(auth()->guard()->check()): ?>
                        <button type="submit" class="tbtn tbtn-purple tp-go"><?php echo icon('play'); ?> <?php echo e(__('Start practice')); ?></button>
                    <?php else: ?>
                        <button type="submit" class="tbtn tbtn-purple tp-go"><?php echo icon('log-in'); ?> <?php echo e(__('Log in to start')); ?></button>
                        <p class="tp-note"><?php echo e(__('Free account. Your scores and weak topics are saved.')); ?></p>
                    <?php endif; ?>
                </div>
                <?php if($recent->isNotEmpty()): ?>
                    <div class="tp-recent">
                        <h3><?php echo e(__('Recent practice')); ?></h3>
                        <?php $__currentLoopData = $recent; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $at = $p->exam?->attempts->sortByDesc('id')->first(); ?>
                            <?php if($at): ?>
                                <a href="<?php echo e($at->status === 'in_progress' ? route('exams.take', $at->token) : route('exams.result', $at->attempt_code)); ?>">
                                    <span><strong><?php echo e(__(\App\Models\PracticeSession::MODES[$p->mode] ?? 'Practice mode')); ?></strong><small><?php echo e(local_date($p->created_at, 'd M, h:i A')); ?> · <?php echo e(__(':n questions', ['n' => num(count($p->question_ids ?? []))])); ?></small></span>
                                    <b><?php echo e($at->status === 'in_progress' ? __('Continue') : num((float) $at->final_marks).'/'.num((float) $at->total_marks)); ?></b>
                                </a>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php endif; ?>
            </aside>
        </form>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
(function () {
    var form = document.getElementById('practice-form');
    if (!form) return;
    var bn = <?php echo e(is_bn() ? 'true' : 'false'); ?>;
    var T = { all: <?php echo json_encode(__('Whole track'), 15, 512) ?>, n: <?php echo json_encode(__(':n selected'), 15, 512) ?>, q: <?php echo json_encode(__(':n questions'), 15, 512) ?>, min: <?php echo json_encode(__(':n min'), 15, 512) ?>, avail: <?php echo json_encode(__(':n questions available'), 15, 512) ?> };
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/practice/index.blade.php ENDPATH**/ ?>