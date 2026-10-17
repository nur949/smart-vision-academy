<?php $__env->startSection('title', $notice->meta_title ?: $notice->title); ?>
<?php $__env->startSection('description', $notice->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($notice->body), 160)); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Notices' => route('notices.index'), $notice->categoryLabel() => null], 'kicker' => $notice->categoryLabel().' notice', 'title' => $notice->title, 'text' => 'Published '.dhaka_time($notice->publishedAt())], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container detail-layout">
        <article class="form-card">
            <?php if($notice->expires_at && $notice->expires_at->isPast()): ?><div class="alert alert-warn">This notice is archived.</div><?php endif; ?>
            <div class="prose"><?php echo $notice->body ?: '<p>See the attachment.</p>'; ?></div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                <?php if($notice->attachment): ?><a href="<?php echo e(media($notice->attachment)); ?>" target="_blank" rel="noopener" class="btn btn-primary"><?php echo icon('download'); ?> Download attachment</a><?php endif; ?>
                <?php if($notice->external_url): ?><a href="<?php echo e($notice->external_url); ?>" target="_blank" rel="noopener" class="btn btn-outline"><?php echo icon('external'); ?> Open link</a><?php endif; ?>
                <?php if($notice->course): ?><a href="<?php echo e($notice->course->url()); ?>" class="btn btn-outline"><?php echo icon('graduation'); ?> <?php echo e($notice->course->title); ?></a><?php endif; ?>
            </div>
        </article>
        <aside>
            <h3>More notices</h3>
            <div class="notice-list"><?php $__currentLoopData = $more; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.notice-row', ['notice' => $m], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\notice.blade.php ENDPATH**/ ?>