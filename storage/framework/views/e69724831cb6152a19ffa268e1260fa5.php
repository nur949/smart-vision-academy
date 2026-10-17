<?php $__env->startSection('title', $user->exists ? 'Edit staff account' : 'Add staff account'); ?>
<?php $__env->startSection('pretitle', 'Staff and roles'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.users.index')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Back</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<form method="POST" action="<?php echo e($user->exists ? route('admin.users.update', $user) : route('admin.users.store')); ?>" class="card" style="max-width:760px">
    <?php echo csrf_field(); ?>
    <?php if($user->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="<?php echo e(old('name', $user->name)); ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Designation</label><input class="form-control" name="designation" value="<?php echo e(old('designation', $user->designation)); ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" class="form-control" name="email" value="<?php echo e(old('email', $user->email)); ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Mobile</label><input class="form-control" name="phone" value="<?php echo e(old('phone', $user->phone)); ?>"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Role</label>
                <select name="role" class="form-select"><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('role', $user->role) === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label">Status</label>
                <select name="status" class="form-select"><option value="active" <?php if(old('status', $user->status) === 'active'): echo 'selected'; endif; ?>>Active</option><option value="suspended" <?php if(old('status', $user->status) === 'suspended'): echo 'selected'; endif; ?>>Suspended</option></select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label"><?php echo e($user->exists ? 'New password' : 'Password'); ?> <?php if (! ($user->exists)): ?><span class="text-danger">*</span><?php endif; ?></label>
                <input type="password" class="form-control" name="password" autocomplete="new-password" <?php if (! ($user->exists)): ?> required <?php endif; ?>>
                <div class="form-hint">At least 10 characters, upper and lower case, and a number.</div>
            </div>
            <?php if($user->exists && $user->hasTwoFactor()): ?>
                <div class="col-md-6 mb-3 d-flex align-items-end"><label class="form-check"><input type="checkbox" class="form-check-input" name="reset_2fa" value="1"><span class="form-check-label">Reset two-step verification (lost phone)</span></label></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary"><?php echo icon('check'); ?> Save</button></div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/users/form.blade.php ENDPATH**/ ?>