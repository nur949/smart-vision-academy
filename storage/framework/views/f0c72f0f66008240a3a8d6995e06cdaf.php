<?php $__env->startSection('title', 'Professional training'); ?>
<?php $__env->startSection('description', setting('training_text', 'Professional training for nurses and midwives: clinical skills, leadership, research methods and more.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Training' => null], 'kicker' => 'Professional training', 'title' => setting('training_title', 'Skills training for *working nurses*'), 'text' => setting('training_text', 'Short practical programmes with certified trainers. Register online and pay by mobile banking.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <?php if($upcoming->isNotEmpty()): ?>
            <div class="grid grid-3" data-reveal-stagger>
                <?php $__currentLoopData = $upcoming; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.training.card', ['t' => $t], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php else: ?>
            <div class="empty"><?php echo icon('award'); ?><h3>No upcoming training right now</h3><p>Leave your number on the <a href="<?php echo e(route('contact', ['dept' => 'training'])); ?>">contact page</a> and we will tell you about the next one.</p></div>
        <?php endif; ?>
        <?php if($past->isNotEmpty()): ?>
            <div class="section-head mt-4"><h2 style="font-size:1.5rem">Past programmes</h2></div>
            <div class="grid grid-3"><?php $__currentLoopData = $past; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.training.card', ['t' => $t], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\training\index.blade.php ENDPATH**/ ?>