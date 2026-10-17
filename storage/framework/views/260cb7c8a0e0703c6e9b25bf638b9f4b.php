<?php $__env->startSection('title', 'Page expired'); ?>
<?php $__env->startSection('content'); ?>
<section class="page-body"><div class="container container-sm"><div class="empty"><?php echo icon('clock'); ?><h3>This page expired</h3><p>For your security, forms expire after a while. Go back, refresh the page and try again.</p><a href="<?php echo e(url()->previous()); ?>" class="btn btn-primary">Go back</a></div></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\errors\419.blade.php ENDPATH**/ ?>