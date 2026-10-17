<?php $hue = (crc32((string) $book->title) % 360); ?>
<div class="book-cover">
    <?php if($book->cover): ?>
        <img src="<?php echo e(media($book->cover)); ?>" alt="<?php echo e($book->title); ?> cover" loading="lazy">
    <?php else: ?>
        <div class="cover-art" style="--h: <?php echo e($hue); ?>" role="img" aria-label="<?php echo e($book->title); ?> cover">
            <span class="ca-top"><?php echo e(setting('site_short_name', 'Smart Vision')); ?> Publications</span>
            <span class="ca-bar"></span>
            <span class="ca-title"><?php echo e(\Illuminate\Support\Str::limit($book->title, 70)); ?></span>
            <?php if($book->edition || $book->author): ?><span class="ca-sub"><?php echo e($book->edition ?: $book->author); ?></span><?php endif; ?>
        </div>
    <?php endif; ?>
    <?php if($flag ?? true): ?>
        <?php if($book->stock <= 0): ?>
            <span class="book-flag tag tag-red"><?php echo e(__('Out of stock')); ?></span>
        <?php elseif($book->hasDiscount()): ?>
            <span class="book-flag tag tag-orange"><?php echo e(num(round((1 - $book->discount_price / max(1, $book->price)) * 100))); ?>% <?php echo e(__('OFF')); ?></span>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\book-cover.blade.php ENDPATH**/ ?>