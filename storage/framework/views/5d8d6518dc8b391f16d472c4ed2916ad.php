<?php $__env->startSection('title', __('Your cart')); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Shop' => route('books.index'), 'Cart' => null], 'title' => 'Your cart', 'text' => $summary['count'] ? __(':n items ready for checkout', ['n' => num($summary['count'])]) : __('Your cart is empty')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container">
        <?php if(! $summary['lines']): ?>
            <div class="empty"><?php echo icon('cart'); ?><h3><?php echo e(__('No books in your cart')); ?></h3><p><?php echo e(__('Find guides, question banks and model tests for your exam.')); ?></p><a href="<?php echo e(route('books.index')); ?>" class="btn btn-primary"><?php echo e(__('Browse books')); ?></a></div>
        <?php else: ?>
            <?php if($summary['problems']): ?>
                <div class="alert alert-warn"><?php $__currentLoopData = $summary['problems']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><div><?php echo e($p); ?></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?> <?php echo e(__('Please change the quantity.')); ?></div>
            <?php endif; ?>
            <div class="cart-layout">
                <form method="POST" action="<?php echo e(route('cart.update')); ?>" class="form-card" style="padding:1rem 1.4rem">
                    <?php echo csrf_field(); ?>
                    <?php $__currentLoopData = $summary['lines']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="cart-item">
                            <a href="<?php echo e($l['book']->url()); ?>" class="thumb"><?php echo $__env->make('site.partials.book-cover', ['book' => $l['book'], 'flag' => false], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></a>
                            <div>
                                <h3><a href="<?php echo e($l['book']->url()); ?>"><?php echo e($l['book']->title); ?></a></h3>
                                <div class="small muted"><?php echo e(__(':p each', ['p' => money($l['price'])])); ?></div>
                                <?php if(isset($summary['problems'][$l['book']->id])): ?><div class="error-text"><?php echo e($summary['problems'][$l['book']->id]); ?></div><?php endif; ?>
                            </div>
                            <div class="item-actions" style="text-align:right">
                                <div class="qty" data-qty>
                                    <button type="button" data-step="-1" aria-label="<?php echo e(__('Less')); ?>"><?php echo icon('minus'); ?></button>
                                    <input type="number" name="qty[<?php echo e($l['book']->id); ?>]" value="<?php echo e($l['qty']); ?>" min="0" max="20" aria-label="<?php echo e(__('Quantity')); ?>">
                                    <button type="button" data-step="1" aria-label="<?php echo e(__('More')); ?>"><?php echo icon('plus'); ?></button>
                                </div>
                                <div class="mt-1"><strong style="color:var(--ink)"><?php echo e(money($l['total'])); ?></strong></div>
                                <button name="remove" value="<?php echo e($l['book']->id); ?>" class="btn btn-sm" style="color:var(--red);padding:.3rem 0"><?php echo icon('trash'); ?> <?php echo e(__('Remove')); ?></button>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <div style="display:flex;justify-content:space-between;gap:1rem;padding-top:1rem;flex-wrap:wrap">
                        <a href="<?php echo e(route('books.index')); ?>" class="btn btn-outline"><?php echo icon('arrow-left'); ?> <?php echo e(__('Continue shopping')); ?></a>
                        <button class="btn btn-outline"><?php echo icon('refresh'); ?> <?php echo e(__('Update cart')); ?></button>
                    </div>
                </form>
                <aside class="summary-card">
                    <h3><?php echo e(__('Order summary')); ?></h3>
                    <div class="sum-row"><span><?php echo e(__('Subtotal')); ?></span><span><?php echo e(money($summary['subtotal'])); ?></span></div>
                    <div class="sum-row"><span><?php echo e(__('Delivery')); ?></span><span class="muted small"><?php echo e(__('Calculated at checkout')); ?></span></div>
                    <?php if($summary['discount'] > 0): ?><div class="sum-row" style="color:var(--green)"><span><?php echo e(__('Coupon :c', ['c' => $summary['coupon']->code])); ?></span><span>-<?php echo e(money($summary['discount'])); ?></span></div><?php endif; ?>
                    <div class="sum-row total"><span><?php echo e(__('Total (before delivery)')); ?></span><span><?php echo e(money($summary['subtotal'] - $summary['discount'])); ?></span></div>
                    <form method="POST" action="<?php echo e(route('checkout.coupon')); ?>" class="coupon-form">
                        <?php echo csrf_field(); ?>
                        <input name="code" class="input" placeholder="<?php echo e(__('Coupon code')); ?>" value="<?php echo e(session('coupon')); ?>" style="text-transform:uppercase">
                        <button class="btn btn-outline"><?php echo e(__('Apply')); ?></button>
                    </form>
                    <?php if($summary['coupon_error']): ?><div class="error-text"><?php echo e($summary['coupon_error']); ?></div><?php endif; ?>
                    <a href="<?php echo e(route('checkout')); ?>" class="btn btn-accent btn-block btn-lg mt-2 <?php echo e($summary['problems'] ? 'disabled' : ''); ?>"><?php echo e(__('Checkout')); ?> <?php echo icon('arrow-right'); ?></a>
                    <p class="small muted center mt-1 mb-0"><?php echo e(__('No account needed. Guest checkout is fine.')); ?></p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\shop\cart.blade.php ENDPATH**/ ?>