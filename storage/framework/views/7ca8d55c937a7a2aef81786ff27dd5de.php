<?php
    $c = $course;
    $color = $c->category?->color ?? $c->category?->parent?->color ?? '#E5383B';
    $off = $c->hasDiscount() ? round((1 - $c->price() / max(1, $c->fee)) * 100) : 0;
    $teacher = $c->instructor;
?>
<article class="course-card cc" style="--cc: <?php echo e($color); ?>">
    <div class="cc-media">
        <?php if($c->thumbnail): ?>
            <img src="<?php echo e(media($c->thumbnail)); ?>" alt="" loading="lazy" width="600" height="375">
        <?php else: ?>
            <div class="course-art" style="--c: <?php echo e($color); ?>">
                <?php echo icon($c->category?->icon ?? 'graduation', 'icon art-icon'); ?>

                <strong><?php echo e(\Illuminate\Support\Str::limit($c->title, 48)); ?></strong>
            </div>
        <?php endif; ?>
        <?php if($c->isFree()): ?><span class="cc-badge free"><?php echo e(__('Free')); ?></span><?php elseif($off >= 5): ?><span class="cc-badge"><?php echo e(num($off)); ?>% <?php echo e(__('OFF')); ?></span><?php endif; ?>
    </div>

    <div class="cc-body">
        <h3 class="cc-title"><a href="<?php echo e($c->url()); ?>" class="cc-stretch"><?php echo e($c->title); ?></a></h3>
        <?php if($teacher): ?><div class="cc-by"><?php echo e($teacher->name); ?></div><?php endif; ?>

        <div class="cc-meta">
            <?php if($c->class_count): ?><span><?php echo icon('play-circle'); ?> <?php echo e(__(':count classes', ['count' => num($c->class_count)])); ?></span><?php endif; ?>
            <?php if($c->exam_count): ?><span><?php echo icon('clipboard-check'); ?> <?php echo e(__(':count exams', ['count' => num($c->exam_count)])); ?></span><?php endif; ?>
        </div>

        <div class="cc-foot">
            <div class="cc-price">
                <?php if($c->isFree()): ?>
                    <strong class="free"><?php echo e(__('Free')); ?></strong>
                <?php else: ?>
                    <strong><?php echo e(money($c->price())); ?></strong>
                    <?php if($c->hasDiscount()): ?><del><?php echo e(money($c->fee)); ?></del><?php endif; ?>
                <?php endif; ?>
            </div>
            <span class="cc-go" aria-hidden="true"><?php echo e($c->isFree() ? __('Join free') : __('Enroll')); ?> <?php echo icon('arrow-right'); ?></span>
        </div>
    </div>
</article>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\partials\course-card.blade.php ENDPATH**/ ?>