<?php $__env->startSection('title', 'QR code not active'); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="page-body">
    <div class="container container-sm">
        <div class="empty">
            <?php echo icon('qr'); ?>

            <h3>This QR code is not active right now</h3>
            <p>The material may be updating. Browse our free resources or contact us and we will send it to you.</p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap">
                <a href="<?php echo e(route('resources.index')); ?>" class="btn btn-primary">Free resources</a>
                <a href="<?php echo e(route('contact')); ?>" class="btn btn-outline">Contact us</a>
            </div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/qr-missing.blade.php ENDPATH**/ ?>