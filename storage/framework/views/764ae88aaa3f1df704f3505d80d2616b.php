<?php $__env->startSection('title', 'Book orders'); ?>
<?php $__env->startSection('pretitle', 'Publications'); ?>
<?php $__env->startSection('actions'); ?>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="<?php echo e(request()->fullUrlWithQuery(['status' => null, 'page' => null])); ?>" class="btn <?php echo e(request('status') ? '' : 'active'); ?>">All</a>
            <?php $__currentLoopData = \App\Models\Order::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(request()->fullUrlWithQuery(['status' => $k, 'page' => null])); ?>" class="btn <?php echo e(request('status') === $k ? 'active' : ''); ?>"><?php echo e($l); ?> <span class="opacity-75"><?php echo e($counts[$k] ?? 0); ?></span></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <form class="d-flex flex-wrap gap-2" method="GET">
            <?php if(request('status')): ?><input type="hidden" name="status" value="<?php echo e(request('status')); ?>"><?php endif; ?>
            <div class="input-icon" style="min-width:260px"><span class="input-icon-addon"><?php echo icon('search'); ?></span><input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Order ID, name, mobile, trx, tracking"></div>
            <select name="payment" class="form-select w-auto" data-autosubmit><option value="">Any payment</option><?php $__currentLoopData = \App\Models\Order::PAYMENT_STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(request('payment') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <input type="date" name="from" value="<?php echo e(request('from')); ?>" class="form-control w-auto">
            <input type="date" name="to" value="<?php echo e(request('to')); ?>" class="form-control w-auto">
            <button class="btn btn-outline-secondary">Apply</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $orders; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><a href="<?php echo e(route('admin.orders.show', $o)); ?>"><code><?php echo e($o->order_no); ?></code></a><?php if (! ($o->user_id)): ?><div class="small text-secondary">Guest</div><?php endif; ?></td>
                    <td><?php echo e($o->name); ?><div class="small text-secondary"><?php echo e($o->phone); ?>, <?php echo e($o->district); ?></div></td>
                    <td><?php echo e($o->items_count); ?></td>
                    <td class="text-nowrap"><?php echo e(money($o->total)); ?></td>
                    <td><div class="small"><?php echo e($o->paymentMethodName()); ?></div><span class="badge <?php echo e(status_badge($o->payment_status)); ?>"><?php echo e($o->paymentLabel()); ?></span></td>
                    <td><span class="badge <?php echo e(status_badge($o->status)); ?>"><?php echo e($o->statusLabel()); ?></span></td>
                    <td class="small text-secondary text-nowrap"><?php echo e(dhaka_time($o->created_at)); ?></td>
                    <td class="text-nowrap"><a href="<?php echo e(route('admin.orders.show', $o)); ?>" class="btn btn-sm btn-outline-primary">Open</a> <a href="<?php echo e(route('admin.orders.invoice', $o)); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Invoice"><?php echo icon('printer'); ?></a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="text-center text-secondary py-5">No orders match.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($orders->hasPages()): ?><div class="card-footer d-flex"><p class="m-0 text-secondary"><?php echo e($orders->total()); ?> orders</p><div class="ms-auto"><?php echo e($orders->links()); ?></div></div><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/orders/index.blade.php ENDPATH**/ ?>