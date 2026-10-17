<?php $n = $notice; $d = $n->publishedAt(); ?>
<a href="<?php echo e(route('notices.show', $n->slug)); ?>" class="notice-row">
    <span class="notice-date"><strong><?php echo e($d?->format('d')); ?></strong><span><?php echo e($d?->format('M')); ?></span></span>
    <span>
        <span class="chips">
            <span class="tag tag-teal"><?php echo e($n->categoryLabel()); ?></span>
            <?php if($n->is_pinned): ?><span class="tag tag-dark"><?php echo icon('pin'); ?> Pinned</span><?php endif; ?>
            <?php if($n->isNew()): ?><span class="tag tag-orange">New</span><?php endif; ?>
        </span>
        <h3><?php echo e($n->title); ?></h3>
    </span>
    <span class="arrow"><?php echo icon('arrow-right'); ?></span>
</a>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\notice-row.blade.php ENDPATH**/ ?>