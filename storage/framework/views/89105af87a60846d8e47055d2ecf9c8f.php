<?php $__env->startSection('title', $resource->meta_title ?: $resource->title); ?>
<?php $__env->startSection('description', $resource->meta_description ?: ($resource->description ?: $resource->typeLabel())); ?>

<?php
    $embed = video_embed($resource->video_url);
    $isPdf = $resource->file && str_ends_with(strtolower($resource->file), '.pdf');
    $isImg = $resource->file && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $resource->file);
    $u = auth()->user();
?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Free resources' => route('resources.index'), $resource->title => null], 'kicker' => $resource->typeLabel(), 'title' => $resource->title, 'text' => $resource->description], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container lesson-layout">
        <div>
            <?php if($error): ?>
                <div class="empty"><?php echo icon('lock'); ?><h3>This resource is for enrolled students</h3><p><?php echo e($error); ?></p>
                    <?php if($resource->course): ?><a href="<?php echo e($resource->course->url()); ?>" class="btn btn-primary">View the course</a><?php endif; ?>
                </div>
            <?php else: ?>
                <?php if($embed): ?>
                    <div class="player mb-3 <?php echo e((string) setting('lms_block_copy', '1') === '1' && $resource->access !== 'public' ? 'no-copy' : ''); ?>">
                        <iframe src="<?php echo e($embed); ?>" title="<?php echo e($resource->title); ?>" allowfullscreen allow="encrypted-media; picture-in-picture"></iframe>
                        <?php if($u && $resource->access !== 'public' && (string) setting('lms_watermark', '1') === '1'): ?><span class="watermark"><?php echo e($u->name); ?> · <?php echo e($u->phone); ?></span><?php endif; ?>
                    </div>
                <?php endif; ?>
                <?php if($isPdf): ?>
                    <div class="pdf-frame mb-3"><iframe src="<?php echo e(route('resources.file', $resource->slug)); ?>#toolbar=<?php echo e($resource->allow_download ? 1 : 0); ?>" title="<?php echo e($resource->title); ?>"></iframe></div>
                <?php elseif($isImg): ?>
                    <img src="<?php echo e(route('resources.file', $resource->slug)); ?>" alt="<?php echo e($resource->title); ?>" style="border-radius:18px" class="mb-3">
                <?php endif; ?>
                <div style="display:flex;gap:.7rem;flex-wrap:wrap">
                    <?php if($resource->file && $resource->allow_download): ?><a href="<?php echo e(route('resources.file', [$resource->slug, 'download' => 1])); ?>" class="btn btn-primary"><?php echo icon('download'); ?> Download</a><?php endif; ?>
                    <?php if($resource->file && ! $isPdf && ! $isImg && ! $resource->allow_download): ?><a href="<?php echo e(route('resources.file', $resource->slug)); ?>" class="btn btn-primary" target="_blank" rel="noopener"><?php echo icon('file-text'); ?> Open file</a><?php endif; ?>
                    <?php if($resource->external_url): ?><a href="<?php echo e($resource->external_url); ?>" class="btn btn-outline" target="_blank" rel="noopener"><?php echo icon('external'); ?> Open link</a><?php endif; ?>
                    <?php if($resource->exam): ?><a href="<?php echo e(route('exams.show', $resource->exam->slug)); ?>" class="btn btn-accent"><?php echo icon('timer'); ?> Start the model test</a><?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <aside>
            <div class="summary-card">
                <h3>About this resource</h3>
                <div class="sum-row"><span>Type</span><span><?php echo e($resource->typeLabel()); ?></span></div>
                <div class="sum-row"><span>Access</span><span><?php echo e(\App\Models\Taxonomy::ACCESS_LEVELS[$resource->access]); ?></span></div>
                <div class="sum-row"><span>Views</span><span><?php echo e(number_format($resource->view_count)); ?></span></div>
                <?php if($resource->book): ?>
                    <hr style="border:0;border-top:1px solid var(--line);margin:1rem 0">
                    <div class="small muted">From the book</div>
                    <a href="<?php echo e($resource->book->url()); ?>" class="link-arrow"><?php echo e($resource->book->title); ?> <?php echo icon('arrow-right'); ?></a>
                <?php endif; ?>
            </div>
            <?php if($related->isNotEmpty()): ?>
                <div class="grid mt-2" style="gap:12px"><?php $__currentLoopData = $related; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.resource-card', ['resource' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\resources\show.blade.php ENDPATH**/ ?>