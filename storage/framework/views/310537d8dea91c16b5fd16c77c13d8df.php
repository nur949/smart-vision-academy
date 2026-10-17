<?php $__env->startSection('title', $exam->meta_title ?: $exam->title); ?>
<?php $__env->startSection('description', $exam->meta_description ?: ($exam->description ?: 'Online model test with timer, negative marking and merit list.')); ?>

<?php $__env->startSection('content'); ?>
<?php echo $__env->make('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), $exam->title => null], 'kicker' => $exam->isPublic() ? 'Free model test' : 'Exam', 'title' => $exam->title, 'text' => $exam->description], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<section class="page-body">
    <div class="container cart-layout">
        <div>
            <div class="fact-grid content-block" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">
                <div class="fact"><small>Questions</small><strong><?php echo e($exam->questions_count); ?></strong></div>
                <div class="fact"><small>Total marks</small><strong><?php echo e($total); ?></strong></div>
                <div class="fact"><small>Time</small><strong><?php echo e($exam->duration_minutes); ?> minutes</strong></div>
                <div class="fact"><small>Negative mark</small><strong><?php echo e((float) $exam->negative_mark > 0 ? (float) $exam->negative_mark.' per wrong' : 'None'); ?></strong></div>
                <?php if($exam->pass_mark !== null): ?><div class="fact"><small>Pass mark</small><strong><?php echo e((float) $exam->pass_mark); ?></strong></div><?php endif; ?>
                <div class="fact"><small>Attempts</small><strong><?php echo e($exam->max_attempts); ?></strong></div>
                <?php if($exam->starts_at): ?><div class="fact"><small>Opens</small><strong><?php echo e(dhaka_time($exam->starts_at)); ?></strong></div><?php endif; ?>
                <?php if($exam->ends_at): ?><div class="fact"><small>Closes</small><strong><?php echo e(dhaka_time($exam->ends_at)); ?></strong></div><?php endif; ?>
            </div>

            <div class="content-block">
                <h2>Before you start</h2>
                <ul class="include-list">
                    <?php if($exam->instructions): ?>
                        <?php $__currentLoopData = preg_split('/\r\n|\n/', $exam->instructions); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $line): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><?php if(trim($line)): ?><li><?php echo icon('check-circle'); ?> <?php echo e($line); ?></li><?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php endif; ?>
                    <li><?php echo icon('timer'); ?> The timer starts when you press Start and does not pause. Answers are saved as you go.</li>
                    <li><?php echo icon('send'); ?> The test submits automatically when time is up.</li>
                    <li><?php echo icon('trophy'); ?> <?php echo e($exam->result_mode === 'instant' ? 'You see your result right after submitting.' : 'Results and the merit list are published by the exam team.'); ?></li>
                    <li><?php echo icon('list'); ?> Ranking: final marks, then fewer wrong answers, then shorter time.</li>
                </ul>
            </div>

            <?php if($attempts->where('status', '!=', 'in_progress')->isNotEmpty()): ?>
                <div class="content-block">
                    <h2>Your attempts</h2>
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Attempt ID</th><th>Date</th><th>Marks</th><th>Merit</th><th></th></tr></thead>
                        <tbody>
                        <?php $__currentLoopData = $attempts->where('status', '!=', 'in_progress'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <tr>
                                <td><code><?php echo e($a->attempt_code); ?></code></td>
                                <td class="small"><?php echo e(dhaka_time($a->submitted_at)); ?></td>
                                <td><?php echo e($a->resultVisible() ? (float) $a->final_marks.' / '.(float) $a->total_marks : 'Pending'); ?></td>
                                <td><?php echo e($a->resultVisible() ? ($a->merit_position ?? '-') : '-'); ?></td>
                                <td><a href="<?php echo e(route('exams.result', $a->attempt_code)); ?>" class="link-arrow">View <?php echo icon('arrow-right'); ?></a></td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </tbody>
                    </table></div>
                </div>
            <?php endif; ?>
        </div>

        <aside class="summary-card">
            <?php if($open): ?>
                <h3>You have a test in progress</h3>
                <p class="muted small">Time keeps running. Continue now.</p>
                <a href="<?php echo e(route('exams.take', $open->token)); ?>" class="btn btn-accent btn-block btn-lg">Continue test <?php echo icon('arrow-right'); ?></a>
            <?php elseif($error === 'login'): ?>
                <h3>Log in to take this test</h3>
                <p class="muted small">It is free. Your results and merit history stay in your account.</p>
                <a href="<?php echo e(route('login')); ?>" class="btn btn-primary btn-block">Log in</a>
                <a href="<?php echo e(route('register')); ?>" class="btn btn-outline btn-block mt-1">Create account</a>
            <?php elseif($error): ?>
                <h3>Not available</h3>
                <div class="alert alert-warn"><?php echo e($error); ?></div>
                <?php if($exam->course && $exam->access === 'course'): ?><a href="<?php echo e($exam->course->url()); ?>" class="btn btn-primary btn-block">View the course</a><?php endif; ?>
                <?php if($exam->resultsReleased()): ?><a href="<?php echo e(route('exams.merit', $exam->slug)); ?>" class="btn btn-outline btn-block mt-1">Merit list</a><?php endif; ?>
            <?php elseif($left <= 0): ?>
                <h3>No attempts left</h3>
                <p class="muted small">You have used all attempts for this test.</p>
                <?php if($exam->resultsReleased()): ?><a href="<?php echo e(route('exams.merit', $exam->slug)); ?>" class="btn btn-outline btn-block">Merit list</a><?php endif; ?>
            <?php else: ?>
                <h3>Ready?</h3>
                <form method="POST" action="<?php echo e(route('exams.start', $exam->slug)); ?>">
                    <?php echo csrf_field(); ?>
                    <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php if(auth()->guard()->guest()): ?>
                        <?php if($exam->collect_guest_info): ?>
                            <div class="field"><label for="guest_name">Your name <span class="req">*</span></label><input class="input" id="guest_name" name="guest_name" value="<?php echo e(old('guest_name')); ?>" required></div>
                            <div class="field"><label for="guest_phone">Mobile number <?php if((string) setting('exam_guest_phone_required', '1') === '1'): ?><span class="req">*</span><?php endif; ?></label><input class="input" id="guest_phone" name="guest_phone" value="<?php echo e(old('guest_phone')); ?>" inputmode="tel" <?php if((string) setting('exam_guest_phone_required', '1') === '1'): echo 'required'; endif; ?> placeholder="01XXXXXXXXX"><div class="hint">Used to find your result and merit later.</div></div>
                            <div class="field"><label for="guest_email">Email (optional)</label><input type="email" class="input" id="guest_email" name="guest_email" value="<?php echo e(old('guest_email')); ?>"></div>
                        <?php endif; ?>
                        <p class="small muted">Or <a href="<?php echo e(route('login')); ?>">log in</a> to save it to your dashboard.</p>
                    <?php endif; ?>
                    <button class="btn btn-accent btn-block btn-lg"><?php echo icon('play'); ?> Start test</button>
                    <p class="small muted center mt-1 mb-0"><?php echo e($left); ?> <?php echo e(\Illuminate\Support\Str::plural('attempt', $left)); ?> left</p>
                </form>
            <?php endif; ?>
            <?php if($exam->resultsReleased() && ! $error): ?>
                <a href="<?php echo e(route('exams.merit', $exam->slug)); ?>" class="link-arrow mt-2" style="display:inline-flex">See merit list <?php echo icon('arrow-right'); ?></a>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/exams/show.blade.php ENDPATH**/ ?>