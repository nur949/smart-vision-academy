<?php $__env->startSection('title', __('My courses')); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><h1><?php echo e(__('My courses')); ?></h1></div>
<?php $__empty_1 = true; $__currentLoopData = $enrollments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="my-course">
        <div class="course-media">
            <?php if($e->course->thumbnail): ?><img src="<?php echo e(media($e->course->thumbnail)); ?>" alt=""><?php else: ?><div class="course-art" style="--c: <?php echo e($e->course->category?->color ?? '#14b8a6'); ?>"><?php echo icon('graduation', 'icon art-icon'); ?></div><?php endif; ?>
        </div>
        <div>
            <div class="chips"><span class="tag <?php echo e($e->grantsAccess() ? 'tag-green' : ($e->isEditable() ? 'tag-orange' : 'tag-red')); ?>"><?php echo e($e->statusLabel()); ?></span><code class="small"><?php echo e($e->enrollment_no); ?></code></div>
            <h3 class="mt-1"><?php echo e($e->course->title); ?></h3>
            <div class="small muted"><?php echo e($e->batch?->name ?? __('Batch to be assigned')); ?> <?php if($e->access_ends_at): ?> · <?php echo e(__('Access until :date', ['date' => local_date($e->access_ends_at)])); ?> <?php endif; ?></div>
            <?php if($e->grantsAccess()): ?><?php $p = $e->progress(); ?><div class="progress"><span style="width:<?php echo e($p); ?>%"></span></div><div class="small muted"><?php echo e(__(':p% complete', ['p' => num($p)])); ?></div><?php endif; ?>
        </div>
        <div>
            <?php if($e->grantsAccess()): ?>
                <a href="<?php echo e(route('student.courses.show', $e)); ?>" class="btn btn-primary"><?php echo icon('play-circle'); ?> <?php echo e(__('Open')); ?></a>
            <?php elseif($e->isEditable()): ?>
                <a href="<?php echo e(route('student.enrollments.edit', $e)); ?>" class="btn btn-outline"><?php echo e(__('Application')); ?></a>
            <?php else: ?>
                <a href="<?php echo e($e->course->url()); ?>" class="btn btn-outline"><?php echo e(__('Course page')); ?></a>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <div class="empty"><?php echo icon('graduation'); ?><h3><?php echo e(__('You have not joined a course yet')); ?></h3><a href="<?php echo e(route('courses.index')); ?>" class="btn btn-primary"><?php echo e(__('Browse courses')); ?></a></div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/student/courses.blade.php ENDPATH**/ ?>