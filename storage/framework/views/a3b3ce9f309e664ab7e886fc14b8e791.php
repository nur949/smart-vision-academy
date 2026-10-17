<?php $__env->startSection('title', $page->meta_title ?: $page->title); ?>
<?php $__env->startSection('description', $page->meta_description ?: $page->excerpt); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => [$page->title => null], 'title' => $page->title, 'text' => $page->excerpt], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<section class="page-body">
    <div class="container container-sm">
        <?php if($page->image): ?><img src="<?php echo e(media($page->image)); ?>" alt="<?php echo e($page->title); ?>" style="border-radius:22px;margin-bottom:1.6rem"><?php endif; ?>
        <div class="prose"><?php echo $page->body; ?></div>
        <p class="small muted mt-3">Last updated <?php echo e(dhaka_date($page->updated_at)); ?></p>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\page.blade.php ENDPATH**/ ?>