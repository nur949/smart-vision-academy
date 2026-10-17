<?php $__env->startSection('title', __('Track your order')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Track order' => null], 'title' => 'Track your *book order*', 'text' => 'Enter the Order ID and the mobile number used at checkout.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container container-sm">
        <form method="GET" class="form-card">
            <div class="form-row">
                <div class="field"><label for="order"><?php echo e(__('Order ID')); ?></label><input class="input" id="order" name="order" value="<?php echo e(request('order')); ?>" placeholder="SVA-26-00012" required style="text-transform:uppercase"></div>
                <div class="field"><label for="phone"><?php echo e(__('Mobile number')); ?></label><input class="input" id="phone" name="phone" value="<?php echo e(request('phone')); ?>" placeholder="01XXXXXXXXX" required inputmode="tel"></div>
            </div>
            <button class="btn btn-primary"><?php echo icon('search'); ?> <?php echo e(__('Track')); ?></button>
        </form>

        <?php if($searched): ?>
            <?php if(! $order): ?>
                <div class="alert alert-error mt-3"><?php echo e(__('No order found with that Order ID and mobile number.')); ?></div>
            <?php else: ?>
                <div class="form-card mt-3">
                    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                        <div><span class="muted small"><?php echo e(__('Order')); ?></span><div class="order-id" style="font-size:1.1rem;margin:0"><?php echo e($order->order_no); ?></div></div>
                        <div style="text-align:right"><span class="muted small"><?php echo e(__('Placed')); ?></span><div><strong style="color:var(--ink)"><?php echo e(local_date($order->created_at, 'd M Y, h:i A')); ?></strong></div></div>
                    </div>
                    <?php if(in_array($order->status, ['cancelled', 'returned'])): ?>
                        <div class="alert alert-error mt-2"><?php echo e(__('This order is :s.', ['s' => __($order->statusLabel())])); ?></div>
                    <?php else: ?>
                        <div class="track-steps">
                            <?php $__currentLoopData = $order->steps(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="track-step <?php echo e($s['done'] ? 'done' : ''); ?>"><span class="dot"><?php echo icon($s['done'] ? 'check' : 'clock'); ?></span><?php echo e(__($s['label'])); ?></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                    <?php if($order->tracking_no): ?><div class="alert alert-info"><?php echo e(__('Courier')); ?>: <strong><?php echo e($order->courier); ?></strong>, <?php echo e(__('tracking number')); ?> <strong><?php echo e($order->tracking_no); ?></strong><?php if($t = \App\Support\Couriers::trackingUrl($order->courier, $order->tracking_no)): ?><br><a href="<?php echo e($t); ?>" target="_blank" rel="noopener"><?php echo e(__('Track on the :c website', ['c' => $order->courier])); ?></a><?php endif; ?></div><?php endif; ?>
                    <div class="sum-row"><span><?php echo e(__('Payment')); ?></span><span><?php echo e($order->paymentMethodName()); ?> · <?php echo e(__($order->paymentLabel())); ?></span></div>
                    <?php $__currentLoopData = $order->items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $i): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div class="sum-row"><span><?php echo e($i->title); ?> × <?php echo e($i->quantity); ?></span><span><?php echo e(money($i->total)); ?></span></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <div class="sum-row total"><span><?php echo e(__('Total')); ?></span><span><?php echo e(money($order->total)); ?></span></div>
                    <a href="<?php echo e(route('orders.invoice', [$order->order_no, 'phone' => $order->phone])); ?>" class="btn btn-outline mt-2" target="_blank" rel="noopener"><?php echo icon('printer'); ?> <?php echo e(__('Invoice')); ?></a>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/shop/track.blade.php ENDPATH**/ ?>