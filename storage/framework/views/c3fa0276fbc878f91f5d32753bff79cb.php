<?php $__env->startSection('title', $category ? $category->label() : __('Shop')); ?>
<?php $__env->startSection('description', __('Nursing admission books, question banks, model test books, OMR sheets and reference books with delivery across Bangladesh. Pay by bKash or cash on delivery.')); ?>

<?php
    $sorts = ['' => __('Recommended'), 'popular' => __('Best selling'), 'newest' => __('Newest'), 'price_low' => __('Price: low to high'), 'price_high' => __('Price: high to low')];
?>

<?php $__env->startSection('content'); ?>
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs"><a href="<?php echo e(route('home')); ?>"><?php echo e(__('Home')); ?></a><?php echo icon('chevron-right'); ?><?php if($category): ?><a href="<?php echo e(route('books.index')); ?>"><?php echo e(__('Shop')); ?></a><?php echo icon('chevron-right'); ?><span><?php echo e($category->label()); ?></span><?php else: ?><span><?php echo e(__('Shop')); ?></span><?php endif; ?></nav>
        <h1><?php echo e($category ? $category->label() : __('Books and study materials')); ?></h1>
        <p><?php echo e(__('Books written for your exam, question banks, model tests and OMR sheets. Delivery inside Dhaka :in, outside Dhaka :out.', ['in' => money(setting('delivery_inside', 70)), 'out' => money(setting('delivery_outside', 130))])); ?></p>
    </div>
</section>

<section class="tl-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips" aria-label="<?php echo e(__('Shop categories')); ?>">
            <a href="<?php echo e(request()->fullUrlWithQuery(['category' => null, 'page' => null])); ?>" class="<?php echo e(! $category ? 'active' : ''); ?>"><?php echo e(__('All')); ?> <b><?php echo e(num($allCount)); ?></b></a>
            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(request()->fullUrlWithQuery(['category' => $g->slug, 'page' => null])); ?>" class="<?php echo e($category?->id === $g->id ? 'active' : ''); ?>"><?php echo e($g->label()); ?> <b><?php echo e(num($g->books_count)); ?></b></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                <?php $__currentLoopData = request()->except(['q', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(is_string($v)): ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php echo icon('search'); ?>

                <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('Search title, author or ISBN')); ?>" aria-label="<?php echo e(__('Search books')); ?>">
            </form>
            <a href="<?php echo e(request()->fullUrlWithQuery(['in_stock' => request('in_stock') ? null : 1, 'page' => null])); ?>" class="ts-stock <?php echo e(request('in_stock') ? 'active' : ''); ?>"><?php echo icon('check-circle'); ?> <?php echo e(__('In stock only')); ?></a>
            <span class="tl-count"><?php echo e(__(':count items', ['count' => num($books->total())])); ?></span>
            <form method="GET" class="tl-sort">
                <?php $__currentLoopData = request()->except(['sort', 'page']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(is_string($v)): ?><input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($v); ?>"><?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <select name="sort" class="select" data-autosubmit aria-label="<?php echo e(__('Sort')); ?>">
                    <?php $__currentLoopData = $sorts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($v); ?>" <?php if((string) request('sort') === $v): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </form>
        </div>

        <?php if($books->count()): ?>
            <div class="ts-grid">
                <?php $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $book): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.book-card', ['book' => $book], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <?php echo e($books->links()); ?>

        <?php else: ?>
            <div class="ll-soon tp-empty"><?php echo icon('book'); ?><h3><?php echo e(__('No items match')); ?></h3><p><a href="<?php echo e(route('books.index')); ?>"><?php echo e(__('See all items')); ?></a></p></div>
        <?php endif; ?>

        <div class="ts-promise">
            <div><?php echo icon('truck'); ?><span><strong><?php echo e(__('Delivery across Bangladesh')); ?></strong><small><?php echo e(__(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days'))); ?></small></span></div>
            <div><?php echo icon('cash'); ?><span><strong><?php echo e(__('Cash on delivery')); ?></strong><small><?php echo e(__('Or pay by bKash, Nagad and Rocket')); ?></small></span></div>
            <div><?php echo icon('graduation'); ?><span><strong><?php echo e(__('Books with courses')); ?></strong><small><?php echo e(__('Some courses include the printed book at no extra cost')); ?></small></span></div>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\shop\index.blade.php ENDPATH**/ ?>