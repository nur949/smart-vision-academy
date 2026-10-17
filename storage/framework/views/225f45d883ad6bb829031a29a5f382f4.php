<?php $__env->startSection('title', __('Book orders')); ?>

<?php $__env->startSection('dash'); ?>
<div class="dash-head"><h1><?php echo e(__('Book orders')); ?></h1><a href="<?php echo e(route('books.index')); ?>" class="btn btn-outline"><?php echo e(__('Bookshop')); ?></a></div>
<?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="panel">
        <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;align-items:center">
            <div><code style="font-weight:800;color:var(--navy)"><?php echo e($o->order_no); ?></code><div class="small muted"><?php echo e(local_date($o->created_at, 'd M Y, h:i A')); ?></div></div>
            <div class="chips"><span class="tag <?php echo e(in_array($o->status, ['delivered']) ? 'tag-green' : (in_array($o->status, ['cancelled', 'returned']) ? 'tag-red' : 'tag-blue')); ?>"><?php echo e($o->statusLabel()); ?></span><span class="tag"><?php echo e($o->paymentLabel()); ?></span></div>
        </div>
        <div class="mt-2"><?php $__currentLoopData = $o->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="sum-row"><span><?php echo e($i->title); ?> × <?php echo e(num($i->quantity)); ?></span><span><?php echo e(money($i->total)); ?></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        <div class="sum-row total"><span><?php echo e(__('Total')); ?></span><span><?php echo e(money($o->total)); ?></span></div>
        <div style="display:flex;gap:.6rem;flex-wrap:wrap" class="mt-1">
            <a href="<?php echo e(route('orders.track', ['order' => $o->order_no, 'phone' => $o->phone])); ?>" class="btn btn-sm btn-primary"><?php echo icon('truck'); ?> <?php echo e(__('Track')); ?></a>
            <a href="<?php echo e(route('orders.invoice', $o->order_no)); ?>" class="btn btn-sm btn-outline" target="_blank" rel="noopener"><?php echo icon('printer'); ?> <?php echo e(__('Invoice')); ?></a>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <div class="empty"><?php echo icon('cart'); ?><h3><?php echo e(__('No orders yet')); ?></h3><a href="<?php echo e(route('books.index')); ?>" class="btn btn-primary"><?php echo e(__('Browse books')); ?></a></div>
<?php endif; ?>
<?php echo e($orders->links()); ?>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\student\orders.blade.php ENDPATH**/ ?>