<?php $__env->startSection('title', __('Leaderboard: :t', ['t' => $exam->title])); ?>

<?php $top = $rows->take(3)->values(); $order = [1, 0, 2]; ?>

<?php $__env->startSection('content'); ?>
<section class="tr-hero lb-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a><?php echo icon('chevron-right'); ?><a href="<?php echo e(route('exams.index')); ?>"><?php echo e(__('Model tests')); ?></a><?php echo icon('chevron-right'); ?><a href="<?php echo e(route('exams.show', $exam->slug)); ?>"><?php echo e($exam->title); ?></a></nav>
        <h1><?php echo e(__('Leaderboard')); ?></h1>
        <p><?php echo e($exam->title); ?></p>
        <div class="lb-chips">
            <span><?php echo icon('users'); ?> <?php echo e(__(':n candidates', ['n' => num($stats['count'])])); ?></span>
            <span><?php echo icon('trophy'); ?> <?php echo e(__('Highest :m', ['m' => num((float) $stats['top'])])); ?><?php if($stats['total']): ?> / <?php echo e(num((float) $stats['total'])); ?><?php endif; ?></span>
            <span><?php echo icon('bar-chart'); ?> <?php echo e(__('Average :m', ['m' => num((float) $stats['avg'])])); ?></span>
        </div>

        <?php if($top->isNotEmpty()): ?>
            <div class="lb-podium">
                <?php $__currentLoopData = $order; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if($r = $top->get($k)): ?>
                        <div class="lb-step p<?php echo e($r->merit_position); ?> <?php echo e(in_array($r->attempt_code, $mine, true) ? 'me' : ''); ?>">
                            <span class="av"><?php echo e(initials($r->candidateName())); ?><b><?php echo e(num($r->merit_position)); ?></b></span>
                            <strong><?php echo e($r->candidateName()); ?></strong>
                            <small><?php echo e(num((float) $r->final_marks)); ?> · <?php echo e($r->durationLabel()); ?></small>
                            <span class="block"><?php echo e(num($r->merit_position)); ?></span>
                        </div>
                    <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="tr-body">
    <div class="container">
        <div class="lb-table-wrap">
            <table class="lb-table">
                <thead><tr><th><?php echo e(__('Rank')); ?></th><th><?php echo e(__('Candidate')); ?></th><th><?php echo e(__('Marks')); ?></th><th class="hide-sm"><?php echo e(__('Correct')); ?></th><th class="hide-sm"><?php echo e(__('Wrong')); ?></th><th><?php echo e(__('Time')); ?></th></tr></thead>
                <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr class="<?php echo e(in_array($r->attempt_code, $mine, true) ? 'me' : ''); ?>">
                        <td><span class="lb-rank <?php echo e($r->merit_position <= 3 ? 'm'.$r->merit_position : ''); ?>"><?php echo e(num($r->merit_position)); ?></span></td>
                        <td><strong><?php echo e($r->candidateName()); ?></strong><?php if(in_array($r->attempt_code, $mine, true)): ?> <em class="lb-you"><?php echo e(__('You')); ?></em><?php endif; ?> <?php if($r->user?->institution): ?><small><?php echo e($r->user->institution); ?></small><?php endif; ?></td>
                        <td><strong><?php echo e(num((float) $r->final_marks)); ?></strong> <span class="muted">/ <?php echo e(num((float) $r->total_marks)); ?></span></td>
                        <td class="hide-sm"><?php echo e(num($r->correct)); ?></td>
                        <td class="hide-sm"><?php echo e(num($r->wrong)); ?></td>
                        <td class="nowrap"><?php echo e($r->durationLabel()); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" class="lb-empty"><?php echo e(__('No ranked candidates yet.')); ?></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <p class="lb-note"><?php echo e(__('Ranked by marks. Equal marks are ranked by fewer wrong answers, then by shorter time.')); ?></p>
        <div class="lb-act"><a href="<?php echo e(route('exams.lookup')); ?>" class="tbtn tbtn-ghostdark"><?php echo e(__('Find my result')); ?></a> <a href="<?php echo e(route('exams.index')); ?>" class="tbtn tbtn-red"><?php echo e(__('More tests')); ?></a></div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\exams\merit.blade.php ENDPATH**/ ?>