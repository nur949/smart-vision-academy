<article class="book-card">
    <a href="<?php echo e($book->url()); ?>"><?php echo $__env->make('site.partials.book-cover', ['book' => $book], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></a>
    <div class="book-info">
        <h3><a href="<?php echo e($book->url()); ?>"><?php echo e($book->title); ?></a></h3>
        <div class="by"><?php echo e($book->author ?: ($book->typeLabel() ?? 'Smart Vision Publications')); ?></div>
        <div class="book-buy">
            <div class="price">
                <strong><?php echo e(money($book->price())); ?></strong>
                <?php if($book->hasDiscount()): ?><del><?php echo e(money($book->price)); ?></del><?php endif; ?>
            </div>
            <form method="POST" action="<?php echo e(route('cart.add')); ?>" data-add-to-cart>
                <?php echo csrf_field(); ?>
                <input type="hidden" name="book_id" value="<?php echo e($book->id); ?>">
                <button class="add-btn" <?php if($book->stock <= 0): echo 'disabled'; endif; ?> aria-label="<?php echo e(__('Add to cart')); ?>" title="<?php echo e($book->stock <= 0 ? __('Out of stock') : __('Add to cart')); ?>"><?php echo icon('cart'); ?></button>
            </form>
        </div>
    </div>
</article>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/partials/book-card.blade.php ENDPATH**/ ?>