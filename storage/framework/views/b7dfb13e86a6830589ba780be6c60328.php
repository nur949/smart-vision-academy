<?php $__env->startSection('title', 'Send notification'); ?>
<?php $__env->startSection('pretitle', 'Operations'); ?>

<?php $__env->startSection('content'); ?>
<div class="row g-3">
    <div class="col-lg-8">
        <form method="POST" action="<?php echo e(route('admin.broadcast.send')); ?>" class="card">
            <?php echo csrf_field(); ?>
            <div class="card-body">
                <?php if($errors->any()): ?><div class="alert alert-danger"><?php echo e($errors->first()); ?></div><?php endif; ?>
                <div class="mb-3">
                    <label class="form-label">Send to</label>
                    <div class="filter-chips">
                        <?php $__currentLoopData = ['all' => 'All active students', 'course' => 'Students of a course', 'batch' => 'One batch']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <label class="btn <?php echo e(old('audience', 'course') === $k ? 'active' : ''); ?>"><input type="radio" name="audience" value="<?php echo e($k); ?>" class="d-none" <?php if(old('audience', 'course') === $k): echo 'checked'; endif; ?>> <?php echo e($l); ?></label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3" data-show-when="audience=course">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select"><option value="">Choose a course</option><?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if((int) old('course_id') === $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                    <div class="col-md-6 mb-3" data-show-when="audience=batch">
                        <label class="form-label">Batch</label>
                        <select name="batch_id" class="form-select"><option value="">Choose a batch</option><?php $__currentLoopData = $batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>" <?php if((int) old('batch_id') === $b->id): echo 'selected'; endif; ?>><?php echo e($b->name); ?> (<?php echo e($b->course?->title); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label">Title</label><input name="title" class="form-control" maxlength="120" required value="<?php echo e(old('title')); ?>" placeholder="For example: Class moved to Friday"></div>
                <div class="mb-3"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="4" maxlength="1000" required><?php echo e(old('message')); ?></textarea><div class="form-hint">Bangla or English. Keep SMS messages short: one SMS holds about 70 Bangla characters.</div></div>
                <div class="mb-3"><label class="form-label">Link (optional)</label><input type="url" name="url" class="form-control" value="<?php echo e(old('url')); ?>" placeholder="https://"></div>
                <label class="form-check">
                    <input type="checkbox" name="sms" value="1" class="form-check-input" <?php if(old('sms')): echo 'checked'; endif; ?> <?php if(! $smsReady): echo 'disabled'; endif; ?>>
                    <span class="form-check-label">Also send by SMS</span>
                    <?php if (! ($smsReady)): ?><span class="form-check-description">Set up an SMS gateway in <a href="<?php echo e(route('admin.settings', 'sms')); ?>">Site settings, SMS</a> first.</span><?php endif; ?>
                </label>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary"><?php echo icon('send'); ?> Send</button></div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h3 class="card-title">Where students see it</h3>
            <p class="text-secondary mb-2">The message appears under the bell in the website and in My Learning notifications. Students with an email address also get it by email when email updates are on.</p>
            <p class="text-secondary mb-0">For a notice that everyone can read on the website, use <a href="<?php echo e(route('admin.resource.index', 'notices')); ?>">Notices</a> instead.</p>
        </div></div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\broadcast.blade.php ENDPATH**/ ?>