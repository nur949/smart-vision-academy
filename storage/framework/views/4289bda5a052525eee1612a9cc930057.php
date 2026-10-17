<?php $__env->startSection('title', 'No access'); ?>
<?php $__env->startSection('content'); ?>
<section class="page-body"><div class="container container-sm"><div class="empty"><?php echo icon('lock'); ?><h3>You do not have access to this page</h3><p><?php echo e($exception->getMessage() ?: 'Log in with the right account, or contact us if you think this is a mistake.'); ?></p><div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap"><a href="<?php echo e(route('home')); ?>" class="btn btn-primary">Go home</a><?php if(auth()->guard()->guest()): ?><a href="<?php echo e(route('login')); ?>" class="btn btn-outline">Log in</a><?php endif; ?></div></div></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\errors\403.blade.php ENDPATH**/ ?>