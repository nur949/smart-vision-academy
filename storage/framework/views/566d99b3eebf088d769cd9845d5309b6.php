<section class="page-hero">
    <?php if(! empty($heroMosaic) && count($heroMosaic)): ?>
        <div class="hero-mosaic" aria-hidden="true">
            <?php $__currentLoopData = $heroMosaic; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><img src="<?php echo e(media($m)); ?>" alt="" loading="lazy" width="300" height="188"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
    <div class="container">
        <nav class="crumbs" aria-label="Breadcrumb">
            <a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a>
            <?php $__currentLoopData = $crumbs ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $label => $url): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php echo icon('chevron-right'); ?>

                <?php if($url): ?><a href="<?php echo e($url); ?>"><?php echo e(__($label)); ?></a><?php else: ?><span><?php echo e(__($label)); ?></span><?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
        <h1><?php echo accent(__($title)); ?></h1>
        <?php if(! empty($text)): ?><p><?php echo e(__($text)); ?></p><?php endif; ?>
        <?php echo e($slot ?? ''); ?>

    </div>
</section>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/partials/page-hero.blade.php ENDPATH**/ ?>