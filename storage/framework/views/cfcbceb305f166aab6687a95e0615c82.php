<?php $__env->startSection('title', 'Course fees'); ?>
<?php $__env->startSection('description', 'Fees, discounts and admission deadlines for every Smart Vision Academy course.'); ?>

<?php $__env->startSection('content'); ?>
<section class="fees-page">
    <div class="container fees-wrap">
        <div class="fees-banner">
            <?php if($img = setting('about_image')): ?><img src="<?php echo e(media($img)); ?>" alt="" aria-hidden="true"><?php endif; ?>
            <div><h1>Course Fees</h1><p>Fees, discounts and admission deadlines for every course on one page.</p></div>
        </div>

        <nav class="fees-tabs" aria-label="Fee categories">
            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="#fee-<?php echo e($g->slug); ?>"><?php echo e($g->name); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>

        <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="fees-group" id="fee-<?php echo e($g->slug); ?>">
                <div class="fees-head">
                    <h2><?php echo e($g->name); ?></h2>
                    <a href="<?php echo e(route('courses.index', ['category' => $g->slug])); ?>" class="btn-enroll">View courses</a>
                </div>
                <?php $__currentLoopData = $g->feeCourses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e($c->url()); ?>" class="fee-row">
                        <div class="info">
                            <h3><?php echo e($c->title); ?></h3>
                            <p><?php echo e(collect([$c->duration ? $c->duration.' course' : null, $c->class_count ? $c->class_count.' classes' : null, $c->exam_count ? $c->exam_count.' exams included' : null])->filter()->join(', ')); ?></p>
                        </div>
                        <div class="fee">
                            <span class="mode"><?php echo icon($c->mode === 'offline' ? 'building' : 'video'); ?> <?php echo e(\App\Models\Taxonomy::COURSE_MODES[$c->mode] ?? 'Online'); ?> fee</span>
                            <?php if($c->hasDiscount()): ?>
                                <span class="was"><del><?php echo e(number_format($c->fee)); ?></del> <b><?php echo e(round((1 - $c->price() / max(1, $c->fee)) * 100)); ?>% off</b></span>
                            <?php endif; ?>
                            <strong><?php echo e($c->isFree() ? 'Free' : money($c->price())); ?></strong>
                            <?php if($c->deadline): ?><small>Apply by <?php echo e(dhaka_date($c->deadline)); ?></small><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <p class="fees-note"><?php echo icon('shield-check'); ?> Pay by bKash, Nagad, Rocket or bank. Your classes open once the payment is verified.</p>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/courses/fees.blade.php ENDPATH**/ ?>