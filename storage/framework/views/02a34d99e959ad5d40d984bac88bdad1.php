<?php $r = $resource; $cls = $r->type === 'video' ? 'video' : (in_array($r->type, ['model_test', 'practice']) ? 'test' : ''); ?>
<a href="<?php echo e($r->url()); ?>" class="res-card">
    <span class="res-icon <?php echo e($cls); ?>"><?php echo icon($r->typeIcon()); ?></span>
    <span>
        <span class="tag <?php echo e($r->access === 'public' ? 'tag-teal' : 'tag-blue'); ?>"><?php echo e($r->typeLabel()); ?><?php echo e($r->access !== 'public' ? ' · Login' : ''); ?></span>
        <h3><?php echo e($r->title); ?></h3>
        <?php if($r->description): ?><p><?php echo e(\Illuminate\Support\Str::limit($r->description, 90)); ?></p><?php endif; ?>
    </span>
</a>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\resource-card.blade.php ENDPATH**/ ?>