
<div class="ml-carousel <?php echo e($type === 'book' ? 'is-books' : ''); ?>" data-carousel>
    <button type="button" class="ml-arrow prev" data-prev aria-label="Previous"><?php echo icon('chevron-left'); ?></button>
    <div class="ml-track" data-track>
        <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $item): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="ml-item">
                <?php if($type === 'book'): ?>
                    <?php echo $__env->make('site.partials.book-card', ['book' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php else: ?>
                    <?php echo $__env->make('site.partials.course-card', ['course' => $item], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <?php endif; ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <button type="button" class="ml-arrow next" data-next aria-label="Next"><?php echo icon('chevron-right'); ?></button>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/partials/carousel.blade.php ENDPATH**/ ?>