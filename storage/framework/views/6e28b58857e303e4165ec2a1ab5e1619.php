<?php $__env->startSection('title', 'Too many requests'); ?>
<?php $__env->startSection('content'); ?>
<section class="page-body"><div class="container container-sm"><div class="empty"><?php echo icon('timer'); ?><h3>Please slow down</h3><p>Too many attempts from your connection. Wait a minute and try again.</p><a href="<?php echo e(route('home')); ?>" class="btn btn-primary">Go home</a></div></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\errors\429.blade.php ENDPATH**/ ?>