<?php $__env->startSection('title', $category ? $category->label() : __('All courses')); ?>
<?php $__env->startSection('description', __('Nursing admission, licensing, recruitment and academic courses with live classes, lecture sheets and model tests.')); ?>

<?php $__env->startSection('content'); ?>
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="Breadcrumb"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a> <?php echo icon('chevron-right'); ?> <span><?php echo e(__('All courses')); ?></span></nav>
        <h1><?php echo e($category ? $category->label() : __('All courses')); ?></h1>
        <p><?php echo e($category?->description ?: __('Choose a course for your exam. Every course has live classes, recordings, lecture sheets and tests.')); ?></p>
    </div>
</section>

<section class="tl-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips" aria-label="<?php echo e(__('Course categories')); ?>">
            <a href="<?php echo e(request()->fullUrlWithQuery(['category' => null, 'page' => null])); ?>" class="<?php echo e(! $category ? 'active' : ''); ?>"><?php echo e(__('All')); ?> <b><?php echo e(num($allCount)); ?></b></a>
            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(request()->fullUrlWithQuery(['category' => $g->slug, 'page' => null])); ?>" class="<?php echo e($category?->id === $g->id ? 'active' : ''); ?>"><?php echo e($g->label()); ?> <b><?php echo e(num($g->courses_count)); ?></b></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                <?php $__currentLoopData = request()->except(['q', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php echo icon('search'); ?>

                <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('Search courses...')); ?>" aria-label="<?php echo e(__('Search courses...')); ?>">
            </form>
            <span class="tl-count"><?php echo e(__(':count courses', ['count' => num($courses->total())])); ?></span>
            <form method="GET" class="tl-sort">
                <?php $__currentLoopData = request()->except(['sort', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <select name="sort" class="select" data-autosubmit aria-label="<?php echo e(__('Sort')); ?>">
                    <option value=""><?php echo e(__('Recommended')); ?></option>
                    <option value="newest" <?php if(request('sort') === 'newest'): echo 'selected'; endif; ?>><?php echo e(__('Newest')); ?></option>
                    <option value="price_low" <?php if(request('sort') === 'price_low'): echo 'selected'; endif; ?>><?php echo e(__('Price: low to high')); ?></option>
                    <option value="price_high" <?php if(request('sort') === 'price_high'): echo 'selected'; endif; ?>><?php echo e(__('Price: high to low')); ?></option>
                </select>
            </form>
        </div>

        <?php if($courses->count()): ?>
            <div class="tl-grid">
                <?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $course): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.course-card', ['course' => $course], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php echo e($courses->links()); ?>

        <?php else: ?>
            <div class="empty"><?php echo icon('search'); ?><h3><?php echo e(__('No courses here yet')); ?></h3><p><?php echo e(__('New batches are added regularly.')); ?> <a href="<?php echo e(route('courses.index')); ?>"><?php echo e(__('See all courses')); ?></a></p></div>
        <?php endif; ?>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\courses\index.blade.php ENDPATH**/ ?>