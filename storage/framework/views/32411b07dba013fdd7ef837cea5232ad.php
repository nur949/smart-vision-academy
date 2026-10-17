<?php $__env->startSection('title', __('Notifications')); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><h1><?php echo e(__('Notifications')); ?></h1></div>
<div class="panel">
    <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php $d = $n->data; $ic = ['success' => 'check-circle', 'warning' => 'alert', 'danger' => 'x'][$d['kind'] ?? ''] ?? 'bell'; ?>
        <div class="notif <?php echo e($n->read_at ? '' : 'unread'); ?>">
            <span class="n-icon"><?php echo icon($ic); ?></span>
            <div>
                <strong><?php echo e($d['title'] ?? __('Update')); ?></strong>
                <p><?php echo e($d['message'] ?? ''); ?></p>
                <time><?php echo e(local_date($n->created_at, 'd M Y, h:i A')); ?></time>
                <?php if(! empty($d['url'])): ?><a href="<?php echo e($d['url']); ?>" class="small ms-2" style="margin-left:.6rem"><?php echo e(__('Open')); ?></a><?php endif; ?>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="muted mb-0"><?php echo e(__('No notifications yet.')); ?></p>
    <?php endif; ?>
    <?php echo e($items->links()); ?>

</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\student\notifications.blade.php ENDPATH**/ ?>