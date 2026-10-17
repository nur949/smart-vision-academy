<?php $__env->startSection('title', 'Free resources'); ?>
<?php $__env->startSection('description', setting('resources_text', 'Free nursing PDFs, sample chapters, syllabus, routines, video classes, guidelines and model tests.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Free resources' => null], 'kicker' => 'Free resources', 'title' => setting('resources_title', 'Study material, *free for everyone*'), 'text' => setting('resources_text', 'PDFs, sample chapters, syllabus, routines, recorded classes, guidelines and book supplements.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <div class="list-toolbar">
            <div class="chips">
                <a href="<?php echo e(request()->fullUrlWithQuery(['type' => null, 'page' => null])); ?>" class="chip <?php echo e(request('type') ? '' : 'active'); ?>">All</a>
                <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['type' => $k, 'page' => null])); ?>" class="chip <?php echo e(request('type') === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <form method="GET" class="search-inline" style="max-width:340px">
                <?php if(request('type')): ?><input type="hidden" name="type" value="<?php echo e(request('type')); ?>"><?php endif; ?>
                <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="input" placeholder="Search resources">
                <button class="btn btn-dark"><?php echo icon('search'); ?></button>
            </form>
        </div>
        <?php if($resources->count()): ?>
            <div class="res-grid" data-reveal-stagger><?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.resource-card', ['resource' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
            <?php echo e($resources->links()); ?>

        <?php else: ?>
            <div class="empty"><?php echo icon('file-text'); ?><h3>Nothing here yet</h3><p>New resources are added regularly.</p></div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\resources\index.blade.php ENDPATH**/ ?>