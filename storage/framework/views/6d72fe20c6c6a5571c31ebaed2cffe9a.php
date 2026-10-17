<article class="card">
    <a href="<?php echo e(route('trainings.show', $t->slug)); ?>" class="card-media"><?php if($t->image): ?><img src="<?php echo e(media($t->image)); ?>" alt="<?php echo e($t->title); ?>" loading="lazy"><?php else: ?><?php echo icon('award', 'icon art-icon'); ?><?php endif; ?></a>
    <div class="card-body">
        <div class="chips">
            <span class="tag tag-blue"><?php echo e(\App\Models\Taxonomy::COURSE_MODES[$t->mode] ?? 'Offline'); ?></span>
            <?php if($t->starts_at): ?><span class="tag tag-teal"><?php echo icon('calendar'); ?> <?php echo e(dhaka_time($t->starts_at, 'd M Y')); ?></span><?php endif; ?>
        </div>
        <h3><a href="<?php echo e(route('trainings.show', $t->slug)); ?>"><?php echo e($t->title); ?></a></h3>
        <p><?php echo e(\Illuminate\Support\Str::limit($t->excerpt, 100)); ?></p>
        <div class="course-foot">
            <div class="price"><?php if((float) $t->fee > 0): ?><strong><?php echo e(money($t->fee)); ?></strong><?php else: ?><strong class="free">Free</strong><?php endif; ?></div>
            <a href="<?php echo e(route('trainings.show', $t->slug)); ?>" class="btn btn-sm btn-ghost"><?php echo e($t->isOpen() ? 'Register' : 'Details'); ?> <?php echo icon('arrow-right'); ?></a>
        </div>
    </div>
</article>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\training\card.blade.php ENDPATH**/ ?>