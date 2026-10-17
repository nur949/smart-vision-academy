<?php $__env->startSection('title', $student->exists ? 'Edit student' : 'Add student'); ?>
<?php $__env->startSection('pretitle', 'Students'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e($student->exists ? route('admin.students.show', $student) : route('admin.students.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Back</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e($student->exists ? route('admin.students.update', $student) : route('admin.students.store')); ?>" class="card" style="max-width:820px">
    <?php echo csrf_field(); ?>
    <?php if($student->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Full name <span class="text-danger">*</span></label><input class="form-control" name="name" value="<?php echo e(old('name', $student->name)); ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Mobile <span class="text-danger">*</span></label><input class="form-control" name="phone" value="<?php echo e(old('phone', $student->phone)); ?>" required placeholder="01XXXXXXXXX"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo e(old('email', $student->email)); ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Institution</label><input class="form-control" name="institution" value="<?php echo e(old('institution', $student->institution)); ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">BNMC registration no.</label><input class="form-control" name="bnmc_reg_no" value="<?php echo e(old('bnmc_reg_no', $student->bnmc_reg_no)); ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">District</label>
                <select class="form-select" name="district"><option value="">Choose</option><?php $__currentLoopData = \App\Models\Taxonomy::DISTRICTS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if(old('district', $student->district) === $d): echo 'selected'; endif; ?>><?php echo e($d); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            </div>
            <div class="col-12 mb-3"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2"><?php echo e(old('address', $student->address)); ?></textarea></div>
            <div class="col-md-6 mb-3"><label class="form-label">Account status</label>
                <select class="form-select" name="status"><option value="active" <?php if(old('status', $student->status) === 'active'): echo 'selected'; endif; ?>>Active</option><option value="suspended" <?php if(old('status', $student->status) === 'suspended'): echo 'selected'; endif; ?>>Suspended (cannot sign in)</option></select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label"><?php echo e($student->exists ? 'Reset password' : 'Password'); ?></label><input type="text" class="form-control" name="password" autocomplete="new-password" placeholder="<?php echo e($student->exists ? 'Leave empty to keep' : 'Leave empty to generate one'); ?>"></div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><?php echo icon('check'); ?> Save student</button></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\students\form.blade.php ENDPATH**/ ?>