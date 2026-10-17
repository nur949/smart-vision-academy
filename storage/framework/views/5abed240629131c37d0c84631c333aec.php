<?php $__env->startSection('title', __('My dashboard')); ?>

<?php
    $first = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;
    $a = $analytics;
    $spark = \App\Support\Analytics::sparkline($a['trend']);
?>

<?php $__env->startSection('dash'); ?>
<div class="ld-head">
    <div>
        <small><?php echo e(local_date(now(), 'l, d M Y')); ?></small>
        <h1><?php echo e(__('Hello, :name', ['name' => $first])); ?></h1>
    </div>
    <div class="ld-head-actions">
        <?php if(Route::has('practice.index')): ?><a href="<?php echo e(route('practice.index')); ?>" class="tbtn tbtn-purple"><?php echo icon('clipboard-check'); ?> <?php echo e(__('Free MCQ practice')); ?></a><?php endif; ?>
        <a href="<?php echo e(route('courses.index')); ?>" class="tbtn tbtn-ghostdark"><?php echo icon('plus'); ?> <?php echo e(__('Join a course')); ?></a>
    </div>
</div>

<?php $__empty_1 = true; $__currentLoopData = $todayLive; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="lc-live">
        <span class="lc-live-ic"><?php echo icon('live'); ?></span>
        <div class="lc-live-t">
            <small><?php echo e(__("Today's live class")); ?></small>
            <strong><?php echo e($l->title); ?></strong>
            <span><?php echo e(local_date($l->live_at, 'h:i A')); ?><?php if($l->live_at->isPast()): ?> · <?php echo e(__('Started')); ?><?php endif; ?></span>
        </div>
        <a href="<?php echo e(route('student.lessons.show', $l->id)); ?>" class="tbtn tbtn-red"><?php echo e(__('Join class')); ?></a>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <?php if($active->isNotEmpty()): ?>
        <div class="lc-live ld-nolive">
            <span class="lc-live-ic"><?php echo icon('live'); ?></span>
            <div class="lc-live-t"><small><?php echo e(__("Today's live class")); ?></small><strong><?php echo e(__('No live class today')); ?></strong><?php if($upcomingLive->isNotEmpty()): ?><span><?php echo e(__('Next: :t, :d', ['t' => $upcomingLive->first()->title, 'd' => local_date($upcomingLive->first()->live_at, 'd M, h:i A')])); ?></span><?php endif; ?></div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php $__currentLoopData = $enrollments->where('status', 'unpaid'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="alert alert-warn" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap">
        <div><strong><?php echo e($e->course->title); ?></strong> · <code><?php echo e($e->enrollment_no); ?></code><br><?php echo e(__('Your seat is saved. Pay :amount online to open your classes.', ['amount' => money($e->amount)])); ?></div>
        <a href="<?php echo e(route('payment.enrollment', $e)); ?>" class="tbtn tbtn-sm tbtn-green"><?php echo e(__('Pay online now')); ?></a>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<?php $__currentLoopData = $enrollments->whereIn('status', ['pending', 'correction', 'rejected']); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <div class="alert <?php echo e($e->status === 'correction' ? 'alert-warn' : ($e->status === 'rejected' ? 'alert-error' : 'alert-info')); ?>" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap">
        <div>
            <strong><?php echo e($e->course->title); ?></strong> · <code><?php echo e($e->enrollment_no); ?></code><br>
            <?php if($e->status === 'pending'): ?> <?php echo e(__('Payment submitted. We are verifying it and will open your classes soon.')); ?>

            <?php elseif($e->status === 'correction'): ?> <?php echo e(__('Please correct your payment details. Note: :note', ['note' => $e->remarks])); ?>

            <?php else: ?> <?php echo e(__('Not approved.')); ?> <?php echo e($e->remarks); ?> <?php endif; ?>
        </div>
        <?php if($e->isEditable()): ?><a href="<?php echo e(route('student.enrollments.edit', $e)); ?>" class="tbtn tbtn-sm <?php echo e($e->status === 'correction' ? 'tbtn-red' : 'tbtn-ghostdark'); ?>"><?php echo e($e->status === 'correction' ? __('Fix payment details') : __('View application')); ?></a><?php endif; ?>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<div class="lc-stats">
    <div><small><?php echo e(__('Active courses')); ?></small><strong><?php echo e(num($stats['courses'])); ?></strong></div>
    <div><small><?php echo e(__('Tests taken')); ?></small><strong><?php echo e(num($stats['tests'])); ?></strong></div>
    <div><small><?php echo e(__('MCQ accuracy')); ?></small><strong><?php echo e($a['accuracy'] !== null ? num($a['accuracy']).'%' : '-'); ?></strong></div>
    <div><small><?php echo e(__('Latest merit position')); ?></small><strong><?php if($a['rank']): ?>#<?php echo e(num($a['rank']['position'])); ?> <em>/ <?php echo e(num($a['rank']['of'])); ?></em><?php else: ?>-<?php endif; ?></strong></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2><?php echo e(__('Continue learning')); ?></h2><a href="<?php echo e(route('student.courses')); ?>" class="ld-link"><?php echo e(__('All my courses')); ?> <?php echo icon('arrow-right'); ?></a></div>
    <?php $__empty_1 = true; $__currentLoopData = $active; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php $p = $e->progress(); ?>
        <a href="<?php echo e(route('student.courses.show', $e)); ?>" class="ld-course">
            <span class="ld-course-media"><?php if($e->course->thumbnail): ?><img src="<?php echo e(media($e->course->thumbnail)); ?>" alt=""><?php else: ?><?php echo icon('graduation'); ?><?php endif; ?></span>
            <span class="ld-course-body">
                <strong><?php echo e($e->course->title); ?></strong>
                <small><?php echo e($e->batch?->name ?? __('All batches')); ?></small>
                <span class="lc-bar ld-bar"><span style="width:<?php echo e($p); ?>%"></span></span>
                <small><?php echo e(__(':p% complete', ['p' => num($p)])); ?></small>
            </span>
            <span class="tbtn tbtn-red tbtn-sm"><?php echo icon('play'); ?> <?php echo e(__('Continue')); ?></span>
        </a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="ll-soon"><?php echo icon('graduation'); ?><h3><?php echo e(__('No active course yet')); ?></h3><p><?php echo e(__('Pick a course for your next exam and start learning.')); ?></p><a href="<?php echo e(route('courses.index')); ?>" class="tbtn tbtn-red mt-2"><?php echo e(__('Browse courses')); ?></a></div>
    <?php endif; ?>
</section>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Subject accuracy')); ?></h2></div>
        <?php $__empty_1 = true; $__currentLoopData = $a['subjects']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="ld-acc">
                <div><span><?php echo e($s['name']); ?></span><b class="<?php echo e($s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '')); ?>"><?php echo e(num($s['pct'])); ?>%</b></div>
                <span class="ld-acc-bar"><span class="<?php echo e($s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '')); ?>" style="width:<?php echo e($s['pct']); ?>%"></span></span>
                <small><?php echo e(__(':c of :t correct', ['c' => num($s['correct']), 't' => num($s['total'])])); ?></small>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('Answer a few MCQs to see your accuracy by subject.')); ?></p>
        <?php endif; ?>
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Score trend')); ?></h2><small class="muted"><?php echo e(__('Last :n exams', ['n' => num($a['trend']->count())])); ?></small></div>
        <?php if($spark): ?>
            <svg class="ld-spark" viewBox="0 0 300 80" preserveAspectRatio="none" role="img" aria-label="<?php echo e(__('Score trend')); ?>">
                <line x1="0" y1="40" x2="300" y2="40" class="mid"/>
                <polyline points="<?php echo e($spark); ?>"/>
                <?php $__currentLoopData = explode(' ', $spark); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php [$x, $y] = explode(',', $pt); ?><circle cx="<?php echo e($x); ?>" cy="<?php echo e($y); ?>" r="3"/><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </svg>
            <div class="ld-spark-l"><span><?php echo e(num((int) $a['trend']->first()->percentage)); ?>%</span><span><?php echo e(num((int) $a['trend']->last()->percentage)); ?>%</span></div>
        <?php else: ?>
            <p class="lc-empty"><?php echo e(__('Your score trend appears after your first exam.')); ?></p>
        <?php endif; ?>
        <h3 class="ld-h3"><?php echo e(__('Weak topics')); ?></h3>
        <?php $__empty_1 = true; $__currentLoopData = $a['weak']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="ld-weak"><span><?php echo e($w['name']); ?></span><b><?php echo e(num($w['pct'])); ?>%</b></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e($a['answered'] ? __('No weak topics. Keep it up.') : __('We will list topics to revise here.')); ?></p>
        <?php endif; ?>
        <?php if($a['weak']->isNotEmpty() && Route::has('practice.index')): ?><a href="<?php echo e(route('practice.index')); ?>" class="tbtn tbtn-purple tbtn-sm mt-2"><?php echo e(__('Practice weak topics')); ?></a><?php endif; ?>
    </section>
</div>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Upcoming exams')); ?></h2><a href="<?php echo e(route('student.exams')); ?>" class="ld-link"><?php echo e(__('All')); ?> <?php echo icon('arrow-right'); ?></a></div>
        <?php $__empty_1 = true; $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="lc-row">
                <span class="lc-row-n"><b><?php echo e(num($x->questions_count)); ?></b><small><?php echo e(__('Qs')); ?></small></span>
                <div class="lc-row-t"><strong><?php echo e($x->title); ?></strong><small><?php echo e($x->starts_at ? local_date($x->starts_at, 'd M, h:i A') : __('Open now')); ?> · <?php echo e(__(':n min', ['n' => num($x->duration_minutes)])); ?></small></div>
                <a href="<?php echo e(route('exams.show', $x->slug)); ?>" class="tbtn tbtn-sm tbtn-green"><?php echo e(__('Start')); ?></a>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('No exams scheduled.')); ?></p>
        <?php endif; ?>
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Recent results')); ?></h2></div>
        <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $at): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <a href="<?php echo e(route('exams.result', $at->attempt_code)); ?>" class="lc-row ld-res">
                <div class="lc-row-t"><strong><?php echo e(\Illuminate\Support\Str::limit($at->exam?->title, 48)); ?></strong><small><?php echo e(local_date($at->submitted_at ?? $at->created_at, 'd M Y')); ?></small></div>
                <b><?php echo e($at->resultVisible() ? num((float) $at->final_marks).'/'.num((float) $at->total_marks) : __('Pending')); ?><?php if($at->resultVisible() && $at->merit_position): ?> <em>#<?php echo e(num($at->merit_position)); ?></em><?php endif; ?></b>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <p class="lc-empty"><?php echo e(__('Take a free model test to see your merit.')); ?> <a href="<?php echo e(route('exams.index')); ?>"><?php echo e(__('Free model tests')); ?></a></p>
        <?php endif; ?>
    </section>
</div>

<?php if($notices->isNotEmpty()): ?>
    <section class="lc-block">
        <div class="lc-block-head"><h2><?php echo e(__('Batch notices')); ?></h2></div>
        <?php $__currentLoopData = $notices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="lc-notice"><small><?php echo e($n->categoryLabel()); ?> · <?php echo e(local_date($n->publishedAt(), 'd M Y')); ?></small><strong><?php if($n->is_public): ?><a href="<?php echo e(route('notices.show', $n->slug)); ?>" style="color:inherit"><?php echo e($n->title); ?></a><?php else: ?><?php echo e($n->title); ?><?php endif; ?></strong></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </section>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.student', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/student/dashboard.blade.php ENDPATH**/ ?>