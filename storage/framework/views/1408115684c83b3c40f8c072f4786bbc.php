<?php $__env->startSection('title', __('Result: :t', ['t' => $exam->title])); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $pct = $visible ? (float) $attempt->percentage : 0;
    $practice = $exam->is_practice;
    $reasons = ['tab_switch' => __('Submitted automatically after leaving the exam screen.'), 'time' => __('Submitted automatically when the time ended.')];
?>

<?php $__env->startSection('content'); ?>
<section class="tr-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a><?php echo icon('chevron-right'); ?><?php if($practice): ?><a href="<?php echo e(Route::has('practice.index') ? route('practice.index') : route('exams.index')); ?>"><?php echo e(__('MCQ practice')); ?></a><?php else: ?><a href="<?php echo e(route('exams.index')); ?>"><?php echo e(__('Model tests')); ?></a><?php echo icon('chevron-right'); ?><a href="<?php echo e(route('exams.show', $exam->slug)); ?>"><?php echo e($exam->title); ?></a><?php endif; ?></nav>
        <div class="tr-grid">
            <div class="tr-ring" style="--p: <?php echo e(min(100, max(0, $pct))); ?>">
                <div><?php if($visible): ?><strong><?php echo e(num((float) $attempt->final_marks)); ?></strong><span><?php echo e(__('of :n marks', ['n' => num((float) $attempt->total_marks)])); ?></span><?php else: ?><strong class="sm"><?php echo e(__('Pending')); ?></strong><span><?php echo e($attempt->status === 'submitted' ? __('Being marked') : __('Not published')); ?></span><?php endif; ?></div>
            </div>
            <div class="tr-main">
                <small><?php echo e(__('Attempt :code', ['code' => $attempt->attempt_code])); ?></small>
                <h1><?php echo e($exam->title); ?></h1>
                <p class="tr-who"><?php echo e($attempt->candidateName()); ?><?php if($attempt->submit_reason && isset($reasons[$attempt->submit_reason])): ?> · <?php echo e($reasons[$attempt->submit_reason]); ?><?php endif; ?></p>
                <?php if($visible): ?>
                    <div class="tr-stats">
                        <div class="g"><b><?php echo e(num($attempt->correct)); ?></b><span><?php echo e(__('Correct')); ?></span></div>
                        <div class="r"><b><?php echo e(num($attempt->wrong)); ?></b><span><?php echo e(__('Wrong')); ?></span></div>
                        <div><b><?php echo e(num($attempt->unanswered)); ?></b><span><?php echo e(__('Skipped')); ?></span></div>
                        <div><b>-<?php echo e(num((float) $attempt->negative_marks)); ?></b><span><?php echo e(__('Negative')); ?></span></div>
                        <div><b><?php echo e($attempt->durationLabel()); ?></b><span><?php echo e(__('Time taken')); ?></span></div>
                        <?php if($attempt->merit_position): ?><div class="p"><b>#<?php echo e(num($attempt->merit_position)); ?></b><span><?php echo e(__('of :n candidates', ['n' => num($candidates)])); ?></span></div><?php endif; ?>
                    </div>
                <?php else: ?>
                    <p><?php echo e(__('Your answers were submitted on :d.', ['d' => local_date($attempt->submitted_at, 'd M Y, h:i A')])); ?> <?php echo e($attempt->status === 'submitted' ? __('Written answers are being marked by the exam team.') : __('The result will appear here when the exam team publishes it.')); ?></p>
                <?php endif; ?>
                <div class="tr-actions">
                    <?php if(! $practice && $exam->resultsReleased()): ?><a href="<?php echo e(route('exams.merit', $exam->slug)); ?>" class="tbtn tbtn-purple"><?php echo icon('trophy'); ?> <?php echo e(__('Leaderboard')); ?></a><?php endif; ?>
                    <?php if($showExplain || $visible): ?><a href="#review" class="tbtn tbtn-ghost"><?php echo icon('check-circle'); ?> <?php echo e(__('Answer review')); ?></a><?php endif; ?>
                    <?php if($practice && Route::has('practice.index')): ?><a href="<?php echo e(route('practice.index')); ?>" class="tbtn tbtn-green"><?php echo icon('refresh'); ?> <?php echo e(__('New practice set')); ?></a><?php else: ?><a href="<?php echo e(route('exams.index')); ?>" class="tbtn tbtn-ghost"><?php echo e(__('More tests')); ?></a><?php endif; ?>
                    <?php if(auth()->guard()->guest()): ?><a href="<?php echo e(route('login')); ?>" class="tbtn tbtn-ghost"><?php echo e(__('Save results to an account')); ?></a><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if($showExplain || $visible): ?>
<section class="tr-body" id="review">
    <div class="container tr-review">
        <div class="tr-review-head">
            <h2><?php echo e(__('Answer review')); ?></h2>
            <div class="tr-filter" role="group" aria-label="<?php echo e(__('Filter')); ?>">
                <button type="button" class="active" data-rf="all"><?php echo e(__('All')); ?></button>
                <button type="button" data-rf="wrong"><?php echo e(__('Wrong')); ?></button>
                <button type="button" data-rf="skip"><?php echo e(__('Skipped')); ?></button>
                <button type="button" data-rf="right"><?php echo e(__('Correct')); ?></button>
            </div>
        </div>
        <?php if($attempt->feedback): ?><div class="tr-feedback"><?php echo e(__('Feedback from the examiner: :f', ['f' => $attempt->feedback])); ?></div><?php endif; ?>
        <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i => $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php
                $a = $answers->get($q->id);
                $kind = ! $q->isMcq() ? 'written' : (! $a || $a->selected_option === null ? 'skip' : ($a->is_correct ? 'right' : 'wrong'));
            ?>
            <article class="tr-q <?php echo e($kind); ?>" data-kind="<?php echo e($kind); ?>">
                <div class="tr-q-head">
                    <span class="no"><?php echo e(__('Question :n', ['n' => num($i + 1)])); ?></span>
                    <?php if($kind === 'skip'): ?><span class="st"><?php echo e(__('Skipped')); ?></span><?php elseif($kind === 'right'): ?><span class="st g"><?php echo e(__('Correct')); ?></span><?php elseif($kind === 'wrong'): ?><span class="st r"><?php echo e(__('Wrong')); ?></span><?php else: ?><span class="st"><?php echo e($a?->marks_awarded !== null ? num((float) $a->marks_awarded).' / '.num((float) ($q->pivot->marks ?? $q->marks)) : __('Not marked yet')); ?></span><?php endif; ?>
                </div>
                <div class="tr-q-text"><?php echo e($q->question); ?></div>
                <?php if($q->image): ?><img src="<?php echo e(media($q->image)); ?>" alt="" class="tr-q-img"><?php endif; ?>
                <?php if($q->isMcq()): ?>
                    <div class="tr-opts">
                        <?php $__currentLoopData = $q->options ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $oi => $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <?php $chosen = $a && $a->selected_option !== null && (int) $a->selected_option === $oi; $right = $showExplain && (int) $q->correct_option === $oi; ?>
                            <div class="tr-opt <?php echo e($right ? 'right' : ($chosen && ! $a->is_correct && $showExplain ? 'wrong' : ($chosen ? 'mine' : ''))); ?>"><span class="l"><?php echo e($L[$oi] ?? $oi + 1); ?></span><span><?php echo e($opt); ?></span><?php if($chosen): ?><em><?php echo e(__('Your answer')); ?></em><?php endif; ?></div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                <?php else: ?>
                    <div class="tr-written"><?php echo e($a?->answer_text ?: __('No answer written.')); ?></div>
                    <?php if($a?->feedback): ?><div class="tr-explain"><?php echo e(__('Examiner: :f', ['f' => $a->feedback])); ?></div><?php endif; ?>
                <?php endif; ?>
                <?php if($showExplain && $q->explanation): ?><div class="tr-explain"><b><?php echo e(__('Explanation')); ?></b> <?php echo e($q->explanation); ?></div><?php endif; ?>
            </article>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
</section>
<?php endif; ?>

<?php if($popup && $visible): ?>
    <div class="tr-pop" data-pop role="dialog" aria-modal="true" aria-labelledby="tr-pop-t">
        <div class="tr-pop-box">
            <div class="tr-ring sm" style="--p: <?php echo e(min(100, max(0, $pct))); ?>"><div><strong><?php echo e(num(round($pct))); ?>%</strong></div></div>
            <h2 id="tr-pop-t"><?php echo e($pct >= 80 ? __('Excellent work!') : ($pct >= 50 ? __('Good effort!') : __('Keep practising!'))); ?></h2>
            <p><?php echo e(__('You scored :m out of :t.', ['m' => num((float) $attempt->final_marks), 't' => num((float) $attempt->total_marks)])); ?><?php if($attempt->merit_position): ?> <?php echo e(__('Your merit position is :p.', ['p' => num($attempt->merit_position)])); ?><?php endif; ?></p>
            <div class="tr-pop-stats">
                <div class="g"><b><?php echo e(num($attempt->correct)); ?></b><small><?php echo e(__('Correct')); ?></small></div>
                <div class="r"><b><?php echo e(num($attempt->wrong)); ?></b><small><?php echo e(__('Wrong')); ?></small></div>
                <div><b><?php echo e(num($attempt->unanswered)); ?></b><small><?php echo e(__('Skipped')); ?></small></div>
            </div>
            <div class="tr-pop-act">
                <a href="#review" class="tbtn tbtn-red" data-pop-close><?php echo e(__('See answers')); ?></a>
                <?php if(! $practice && $exam->resultsReleased()): ?><a href="<?php echo e(route('exams.merit', $exam->slug)); ?>" class="tbtn tbtn-ghostdark"><?php echo e(__('Leaderboard')); ?></a><?php endif; ?>
            </div>
            <button type="button" class="tr-pop-x" data-pop-close aria-label="<?php echo e(__('Close')); ?>"><?php echo icon('x'); ?></button>
        </div>
    </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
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
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\exams\result.blade.php ENDPATH**/ ?>