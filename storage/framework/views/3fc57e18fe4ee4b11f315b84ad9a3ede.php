<?php $__env->startSection('title', __('Exams and results')); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><h1><?php echo e(__('Exams and results')); ?></h1><a href="<?php echo e(route('exams.index')); ?>" class="btn btn-outline"><?php echo e(__('Free model tests')); ?></a></div>

<?php if($available->isNotEmpty()): ?>
    <div class="panel">
        <div class="panel-head"><h2><?php echo e(__('Exams for your courses')); ?></h2></div>
        <div class="test-grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr))"><?php $__currentLoopData = $available; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.test-card', ['exam' => $x, 'light' => true], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
    </div>
<?php endif; ?>

<div class="panel">
    <div class="panel-head"><h2><?php echo e(__('My attempts')); ?></h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th><?php echo e(__('Exam')); ?></th><th><?php echo e(__('Date')); ?></th><th><?php echo e(__('Marks')); ?></th><th>%</th><th><?php echo e(__('Result')); ?></th><th><?php echo e(__('Correct / wrong')); ?></th><th><?php echo e(__('Merit')); ?></th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><strong style="color:var(--ink)"><?php echo e($a->exam?->title); ?></strong><div class="small muted"><code><?php echo e($a->attempt_code); ?></code></div></td>
                    <td class="small"><?php echo e(local_date($a->submitted_at ?? $a->started_at, 'd M Y, h:i A')); ?></td>
                    <td><?php if($a->status === 'in_progress'): ?><span class="tag tag-orange"><?php echo e(__('In progress')); ?></span><?php elseif($a->resultVisible()): ?><strong><?php echo e(num((float) $a->final_marks)); ?></strong>/<?php echo e(num((float) $a->total_marks)); ?><?php else: ?><span class="tag"><?php echo e(__('Pending')); ?></span><?php endif; ?></td>
                    <td><?php echo e($a->resultVisible() ? num((float) $a->percentage).'%' : '-'); ?></td>
                    <td><?php if($a->resultVisible() && $a->passed !== null): ?><span class="tag <?php echo e($a->passed ? 'tag-green' : 'tag-red'); ?>"><?php echo e($a->passed ? __('Pass') : __('Fail')); ?></span><?php else: ?> - <?php endif; ?></td>
                    <td class="small"><?php echo e($a->resultVisible() ? num($a->correct).' / '.num($a->wrong) : '-'); ?></td>
                    <td><?php echo e($a->resultVisible() && $a->merit_position ? '#'.num($a->merit_position) : '-'); ?></td>
                    <td><a href="<?php echo e($a->status === 'in_progress' ? route('exams.take', $a->token) : route('exams.result', $a->attempt_code)); ?>" class="link-arrow"><?php echo e($a->status === 'in_progress' ? __('Continue') : __('View')); ?> <?php echo icon('arrow-right'); ?></a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="center muted" style="padding:2rem"><?php echo e(__('No attempts yet.')); ?></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo e($attempts->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/student/exams.blade.php ENDPATH**/ ?>