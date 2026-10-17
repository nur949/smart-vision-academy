<?php $__env->startSection('title', $archive ? 'Notice archive' : 'Notices'); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Notices' => null], 'kicker' => 'Notice board', 'title' => setting('notices_title', $archive ? 'Notice *archive*' : 'Latest *notices*'), 'text' => setting('notices_text', 'Course, class, exam, result, book, job, licensing, higher education, training and scholarship notices.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container container-sm" style="max-width:960px">
        <div class="list-toolbar">
            <div class="chips blog-bar">
                <a href="<?php echo e(route('notices.index')); ?>" class="chip <?php echo e(! $archive && ! request('category') ? 'active' : ''); ?>">Current</a>
                <?php $__currentLoopData = \App\Models\Taxonomy::NOTICE_CATEGORIES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['category' => $k, 'page' => null])); ?>" class="chip <?php echo e(request('category') === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('notices.index', ['view' => 'archive'])); ?>" class="chip <?php echo e($archive ? 'active' : ''); ?>"><?php echo icon('history'); ?> Archive</a>
            </div>
        </div>
        <form method="GET" class="search-inline mb-3" style="max-width:100%">
            <?php $__currentLoopData = request()->except(['q', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <input type="search" name="q" value="<?php echo e(request('q')); ?>" class="input" placeholder="Search notices">
            <button class="btn btn-dark"><?php echo icon('search'); ?></button>
        </form>
        <div class="notice-list">
            <?php $__empty_1 = true; $__currentLoopData = $notices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><?php echo $__env->make('site.partials.notice-row', ['notice' => $n], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="empty"><?php echo icon('bell'); ?><h3>No notices</h3></div><?php endif; ?>
        </div>
        <?php echo e($notices->links()); ?>

    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/pages/notices.blade.php ENDPATH**/ ?>