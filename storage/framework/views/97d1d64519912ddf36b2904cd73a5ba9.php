<?php $__env->startSection('title', $post->meta_title ?: $post->title); ?>
<?php $__env->startSection('description', $post->meta_description ?: $post->excerpt); ?>
<?php $__env->startSection('og_image', media($post->image) ?? ''); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Career' => route('career'), $post->title => null], 'kicker' => $post->typeLabel(), 'title' => $post->title, 'text' => $post->excerpt], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container detail-layout">
        <article>
            <?php if($post->image): ?><img src="<?php echo e(media($post->image)); ?>" alt="<?php echo e($post->title); ?>" style="border-radius:22px;margin-bottom:1.6rem"><?php endif; ?>
            <?php if($post->video_url && video_embed($post->video_url)): ?><div class="video-frame mb-3"><iframe src="<?php echo e(video_embed($post->video_url)); ?>" title="<?php echo e($post->title); ?>" allowfullscreen loading="lazy"></iframe></div><?php endif; ?>
            <div class="prose"><?php echo $post->body; ?></div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                <?php if($post->file): ?><a href="<?php echo e(media($post->file)); ?>" class="btn btn-primary" target="_blank" rel="noopener"><?php echo icon('download'); ?> Download</a><?php endif; ?>
                <?php if($post->external_url): ?><a href="<?php echo e($post->external_url); ?>" class="btn btn-outline" target="_blank" rel="noopener"><?php echo icon('external'); ?> Official link</a><?php endif; ?>
            </div>
        </article>
        <aside>
            <div class="summary-card">
                <?php if($post->deadline): ?><div class="alert alert-warn">Deadline: <strong><?php echo e(dhaka_date($post->deadline)); ?></strong></div><?php endif; ?>
                <h3>Need guidance?</h3>
                <p class="small muted">Our counsellors help with applications, documents and interviews.</p>
                <a href="<?php echo e(route('career')); ?>#counselling" class="btn btn-accent btn-block">Request counselling</a>
            </div>
            <?php $__currentLoopData = $more; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route('career.show', $m->slug)); ?>" class="res-card mt-2"><span class="res-icon"><?php echo icon('briefcase'); ?></span><span><span class="tag tag-teal"><?php echo e($m->typeLabel()); ?></span><h3><?php echo e($m->title); ?></h3></span></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\career-post.blade.php ENDPATH**/ ?>