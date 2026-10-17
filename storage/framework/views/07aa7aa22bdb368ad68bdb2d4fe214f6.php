<?php $__env->startSection('title', 'Page not found'); ?>
<?php $__env->startSection('content'); ?>
<section class="page-body"><div class="container container-sm"><div class="empty"><?php echo icon('compass'); ?><h3>We could not find that page</h3><p>The link may be old or mistyped.</p><div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap"><a href="<?php echo e(route('home')); ?>" class="btn btn-primary">Go home</a><a href="<?php echo e(route('courses.index')); ?>" class="btn btn-outline">Courses</a><a href="<?php echo e(route('books.index')); ?>" class="btn btn-outline">Books</a></div></div></div></section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\errors\404.blade.php ENDPATH**/ ?>