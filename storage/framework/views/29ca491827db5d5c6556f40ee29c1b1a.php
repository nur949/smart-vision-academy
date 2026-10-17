<?php $__env->startSection('title', __('Order received')); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="page-body">
    <div class="container">
        <div class="order-success form-card">
            <div class="big-icon"><?php echo icon('check-circle'); ?></div>
            <h1 style="font-size:2rem"><?php echo e(__('Thank you, :name', ['name' => $order->name])); ?></h1>
            <p class="muted"><?php echo e(__('Your order has been received. Keep this Order ID to track it.')); ?></p>
            <div class="order-id"><?php echo e($order->order_no); ?></div>
            <div class="sum-row"><span><?php echo e(__('Total')); ?></span><strong><?php echo e(money($order->total)); ?></strong></div>
            <div class="sum-row"><span><?php echo e(__('Payment')); ?></span><span><?php echo e($order->paymentMethodName()); ?> · <?php echo e(__($order->paymentLabel())); ?></span></div>
            <div class="sum-row"><span><?php echo e(__('Deliver to')); ?></span><span><?php echo e($order->district); ?></span></div>
            <div class="alert alert-info mt-2 small" style="text-align:left">
                <?php if($order->payment_method === 'sslcommerz' && $order->payment_status !== 'verified'): ?>
                    <?php echo e(__('Your order is saved but not paid yet.')); ?> <a href="<?php echo e(route('payment.order', $order->order_no)); ?>"><strong><?php echo e(__('Pay online now')); ?></strong></a>
                <?php elseif($order->payment_method === 'sslcommerz'): ?>
                    <?php echo e(__('Payment received online. We will pack and ship your books.')); ?>

                <?php elseif($order->payment_method === 'cod'): ?>
                    <?php echo e(__('We will call :p to confirm, then ship. Pay the courier in cash on delivery.', ['p' => $order->phone])); ?>

                <?php else: ?>
                    <?php echo e(__('We will verify your payment (:t), confirm the order and ship it.', ['t' => $order->transaction_id ?: __('details pending')])); ?>

                <?php endif; ?>
            </div>
            <div style="display:flex;gap:.7rem;justify-content:center;flex-wrap:wrap" class="mt-2">
                <a href="<?php echo e(route('orders.track', ['order' => $order->order_no, 'phone' => $order->phone])); ?>" class="btn btn-primary"><?php echo icon('truck'); ?> <?php echo e(__('Track order')); ?></a>
                <a href="<?php echo e(route('orders.invoice', $order->order_no)); ?>" class="btn btn-outline" target="_blank" rel="noopener"><?php echo icon('printer'); ?> <?php echo e(__('Invoice')); ?></a>
                <a href="<?php echo e(route('books.index')); ?>" class="btn btn-outline"><?php echo e(__('Keep shopping')); ?></a>
            </div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/shop/thanks.blade.php ENDPATH**/ ?>