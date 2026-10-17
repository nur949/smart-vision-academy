<?php $__env->startSection('title', 'Staff and roles'); ?>
<?php $__env->startSection('pretitle', 'Governance'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.users.create')); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> Add staff</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>2-step</th><th>Status</th><th>Last sign in</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $users; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td class="fw-medium"><?php echo e($u->name); ?><div class="small text-secondary"><?php echo e($u->designation); ?></div></td>
                    <td><span class="badge bg-teal-lt"><?php echo e($u->roleLabel()); ?></span></td>
                    <td class="small"><?php echo e($u->email); ?><div class="text-secondary"><?php echo e($u->phone); ?></div></td>
                    <td><?php if($u->hasTwoFactor()): ?><span class="text-green"><?php echo icon('shield-check'); ?></span><?php else: ?><span class="text-secondary small">Off</span><?php endif; ?></td>
                    <td><span class="badge <?php echo e(status_badge($u->status)); ?>"><?php echo e($u->status); ?></span></td>
                    <td class="small text-secondary"><?php echo e($u->last_login_at ? dhaka_time($u->last_login_at) : 'Never'); ?></td>
                    <td class="text-nowrap">
                        <div class="btn-list flex-nowrap">
                            <a href="<?php echo e(route('admin.users.edit', $u)); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if (! ($u->isSuperAdmin())): ?>
                                <form method="POST" action="<?php echo e(route('admin.users.destroy', $u)); ?>" data-confirm="Delete <?php echo e($u->name); ?>?"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                                    <button class="btn btn-sm btn-outline-danger btn-icon"><?php echo icon('trash'); ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>

<form method="POST" action="<?php echo e(route('admin.users.matrix')); ?>" class="card">
    <?php echo csrf_field(); ?>
    <div class="card-header">
        <h3 class="card-title">Role permissions</h3>
        <div class="card-actions text-secondary small">Super Admin always has every permission.</div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table matrix">
            <thead>
            <tr>
                <th>Permission</th>
                <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <?php if (! ($key === 'super_admin')): ?><th><?php echo e($label); ?></th><?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tr>
            </thead>
            <tbody>
            <?php $__currentLoopData = $permissions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $perm => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($label); ?></td>
                    <?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $rl): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if (! ($key === 'super_admin')): ?>
                            <td><input type="checkbox" class="form-check-input" name="grants[<?php echo e($key); ?>][]" value="<?php echo e($perm); ?>" <?php if(in_array($perm, $grants[$key] ?? [], true)): echo 'checked'; endif; ?> <?php if(in_array($perm, ['users', 'backups', 'activity'], true)): echo 'disabled'; endif; ?>></td>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex align-items-center">
        <span class="text-secondary small">Users and roles, backups and activity logs stay with the Super Admin.</span>
        <button class="btn btn-primary ms-auto"><?php echo icon('check'); ?> Save permissions</button>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\users\index.blade.php ENDPATH**/ ?>