<?php $__env->startSection('title', 'Manual enrollment'); ?>
<?php $__env->startSection('pretitle', 'Enrollments'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.enrollments.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Back</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e(route('admin.enrollments.store')); ?>" class="card" style="max-width:720px">
    <?php echo csrf_field(); ?>
    <div class="card-body">
        <p class="text-secondary">For walk-in or cash admissions. The student must already have an account.</p>
        <div class="mb-3"><label class="form-label">Student email or mobile <span class="text-danger">*</span></label><input class="form-control" name="student" value="<?php echo e(old('student')); ?>" required></div>
        <div class="mb-3">
            <label class="form-label">Course <span class="text-danger">*</span></label>
            <select name="course_id" class="form-select" required>
                <option value="">Choose a course</option>
                <?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($c->id); ?>" <?php if(old('course_id') == $c->id): echo 'selected'; endif; ?>><?php echo e($c->title); ?> (<?php echo e(money($c->price())); ?>)</option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Batch</label>
            <select name="batch_id" class="form-select">
                <option value="">No batch</option>
                <?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php $__currentLoopData = $c->batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($b->id); ?>"><?php echo e($c->title); ?> / <?php echo e($b->name); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">Amount received</label><input type="number" step="0.01" class="form-control" name="amount" value="<?php echo e(old('amount')); ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Method</label><input class="form-control" name="payment_method" value="<?php echo e(old('payment_method', 'cash')); ?>"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Receipt / transaction</label><input class="form-control" name="transaction_id" value="<?php echo e(old('transaction_id')); ?>"></div>
        </div>
        <label class="form-check"><input type="checkbox" class="form-check-input" name="approve" value="1" checked><span class="form-check-label">Approve now and open LMS access</span></label>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><?php echo icon('check'); ?> Create enrollment</button></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\enrollments\create.blade.php ENDPATH**/ ?>