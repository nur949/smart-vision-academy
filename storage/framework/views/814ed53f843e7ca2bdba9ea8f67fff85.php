<?php $__env->startSection('title', __('Frequently asked questions')); ?>

<?php $__env->startSection('content'); ?>
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="Breadcrumb"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a> <?php echo icon('chevron-right'); ?> <span><?php echo e(__('FAQ')); ?></span></nav>
        <h1><?php echo e(__('Frequently asked questions')); ?></h1>
        <p><?php echo e(__('Answers about admission, payment, classes, exams and book delivery.')); ?></p>
    </div>
</section>
<section class="tsec">
    <div class="container container-sm">
        <?php $__empty_1 = true; $__currentLoopData = $faqs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <h2 class="tfaq-h"><?php echo e(__(\App\Models\Faq::GROUPS[$group] ?? 'General')); ?></h2>
            <div class="faq-list mb-3"><?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $f): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><details><summary><?php echo e($f->question); ?> <?php echo icon('plus'); ?></summary><div class="answer"><?php echo nl2br(e($f->answer)); ?></div></details><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="empty"><?php echo icon('help'); ?><h3><?php echo e(__('No questions yet')); ?></h3></div>
        <?php endif; ?>
        <div class="tfaq-cta"><?php echo e(__('Still have a question?')); ?> <a href="<?php echo e(route('contact')); ?>"><?php echo e(__('Contact us')); ?></a></div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/pages/faq.blade.php ENDPATH**/ ?>