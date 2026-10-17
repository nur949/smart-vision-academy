<?php $__env->startSection('title', 'Research and consultancy'); ?>
<?php $__env->startSection('description', setting('research_text', 'Research proposals, data collection and analysis, academic guidance and institutional consultancy for nursing and health.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Research and consultancy' => null], 'kicker' => 'Research and consultancy', 'title' => setting('research_title', 'Research support from *proposal to publication*'), 'text' => setting('research_text', 'Proposal writing, data collection and analysis, academic guidance and consultancy for nursing institutions and health organisations.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container">
        <div class="feature-grid" data-reveal-stagger>
            <?php $__empty_1 = true; $__currentLoopData = $services; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="feature">
                    <span class="f-icon"><?php echo icon($s->icon ?: 'microscope'); ?></span>
                    <h3><?php echo e($s->title); ?></h3>
                    <p><?php echo e($s->excerpt); ?></p>
                    <?php if($s->body): ?><details class="mt-1"><summary class="link-arrow" style="cursor:pointer">Details</summary><div class="prose small mt-1"><?php echo $s->body; ?></div></details><?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="empty" style="grid-column:1/-1">Service details coming soon.</div>
            <?php endif; ?>
        </div>
        <div class="split mt-4" style="align-items:start">
            <div>
                <span class="kicker">Work with us</span>
                <h2>Tell us about your project</h2>
                <p class="muted">Students, faculty members and institutions can request a consultation. Share the topic, timeline and what help you need.</p>
            </div>
            <?php echo $__env->make('site.pages.inquiry-form', ['department' => 'research', 'heading' => 'Request a consultation', 'subject' => 'Research / consultancy'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/pages/research.blade.php ENDPATH**/ ?>