<?php $__env->startSection('title', 'Career and higher education'); ?>
<?php $__env->startSection('description', setting('career_text', 'Post Basic, MPH and MSN pathways, scholarships, job opportunities, CV and interview guidance.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Career and higher education' => null], 'title' => setting('career_title', 'Plan your *next step*'), 'text' => setting('career_text', 'Post Basic, MPH and MSN pathways, scholarships, opportunities and CV help. Book a counselling session any time.')], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <div class="blog-bar">
            <a href="<?php echo e(route('career')); ?>" class="<?php echo e(request('type') ? '' : 'active'); ?>">All</a>
            <?php $__currentLoopData = \App\Models\Taxonomy::CAREER_TYPES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(route('career', ['type' => $k])); ?>" class="<?php echo e(request('type') === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <?php if($posts->count()): ?>
            <?php
                $lead = $posts->first();
                $side = $posts->slice(1, 1)->first();
                $rest = $posts->slice($side ? 2 : 1);
            ?>
            <div class="blog-top">
                <a href="<?php echo e(route('career.show', $lead->slug)); ?>" class="blog-lead">
                    <?php if($lead->image): ?><img src="<?php echo e(media($lead->image)); ?>" alt="<?php echo e($lead->title); ?>" loading="lazy"><?php endif; ?>
                    <span class="txt"><span class="tg"><?php echo e($lead->typeLabel()); ?></span><strong><?php echo e($lead->title); ?></strong><span><?php echo e(\Illuminate\Support\Str::limit($lead->excerpt, 180)); ?></span></span>
                </a>
                <?php if($side): ?>
                    <a href="<?php echo e(route('career.show', $side->slug)); ?>" class="blog-card">
                        <span class="ph"><?php if($side->image): ?><img src="<?php echo e(media($side->image)); ?>" alt="<?php echo e($side->title); ?>" loading="lazy"><?php endif; ?></span>
                        <span class="bd"><span class="tg"><?php echo e($side->typeLabel()); ?></span><strong><?php echo e($side->title); ?></strong><span class="ex"><?php echo e(\Illuminate\Support\Str::limit($side->excerpt, 150)); ?></span></span>
                    </a>
                <?php endif; ?>
            </div>
            <?php if($rest->isNotEmpty()): ?>
                <div class="blog-grid">
                    <?php $__currentLoopData = $rest; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a href="<?php echo e(route('career.show', $p->slug)); ?>" class="blog-card">
                            <span class="ph"><?php if($p->image): ?><img src="<?php echo e(media($p->image)); ?>" alt="<?php echo e($p->title); ?>" loading="lazy"><?php endif; ?></span>
                            <span class="bd"><span class="meta"><span class="tg"><?php echo e($p->typeLabel()); ?></span><?php if($p->deadline): ?><span><?php echo icon('calendar'); ?> <?php echo e(dhaka_date($p->deadline)); ?></span><?php endif; ?></span><strong><?php echo e($p->title); ?></strong><span class="ex"><?php echo e(\Illuminate\Support\Str::limit($p->excerpt, 120)); ?></span></span>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
            <?php endif; ?>
            <?php echo e($posts->links()); ?>

        <?php else: ?>
            <div class="empty"><?php echo icon('briefcase'); ?><h3>Nothing here yet</h3></div>
        <?php endif; ?>

        <?php if($resources->isNotEmpty() || $books->isNotEmpty()): ?>
            <div class="ml-head mt-4"><h2>CV and career resources</h2></div>
            <div class="res-grid"><?php $__currentLoopData = $resources; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.resource-card', ['resource' => $r], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
            <?php if($books->isNotEmpty()): ?><div class="book-grid mt-3"><?php $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php echo $__env->make('site.partials.book-card', ['book' => $b], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?>
        <?php endif; ?>

        <div class="split mt-4" style="align-items:start" id="counselling">
            <div>
                <h2>Talk to a career counsellor</h2>
                <p class="muted">Not sure between Post Basic, MPH or a job abroad? Tell us about yourself and a counsellor will call you.</p>
                <ul class="include-list"><li><?php echo icon('check-circle'); ?> Higher study planning and admission guidance</li><li><?php echo icon('check-circle'); ?> Scholarship and application timelines</li><li><?php echo icon('check-circle'); ?> CV, cover letter and interview preparation</li></ul>
            </div>
            <?php echo $__env->make('site.pages.inquiry-form', ['department' => 'career', 'heading' => 'Request counselling', 'subject' => 'Career counselling'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\pages\career.blade.php ENDPATH**/ ?>