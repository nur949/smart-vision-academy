<?php $__env->startSection('title', 'Students'); ?>
<?php $__env->startSection('pretitle', 'Operations'); ?>
<?php $__env->startSection('actions'); ?>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
        </div>
    </div>
    <a href="<?php echo e(route('admin.students.create')); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> Add student</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <div class="input-icon" style="min-width:280px">
                <span class="input-icon-addon"><?php echo icon('search'); ?></span>
                <input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Name, mobile, email, BNMC no., institution">
            </div>
            <div class="filter-chips">
                <a href="<?php echo e(request()->fullUrlWithQuery(['status' => null, 'enrolled' => null])); ?>" class="btn <?php echo e(request('status') || request('enrolled') ? '' : 'active'); ?>">All</a>
                <a href="<?php echo e(request()->fullUrlWithQuery(['enrolled' => 1, 'status' => null])); ?>" class="btn <?php echo e(request('enrolled') ? 'active' : ''); ?>">Enrolled</a>
                <a href="<?php echo e(request()->fullUrlWithQuery(['status' => 'suspended', 'enrolled' => null])); ?>" class="btn <?php echo e(request('status') === 'suspended' ? 'active' : ''); ?>">Suspended</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Student</th><th>Mobile</th><th>Institution</th><th>Enrollments</th><th>Orders</th><th>Tests</th><th>Status</th><th>Joined</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $students; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><a href="<?php echo e(route('admin.students.show', $s)); ?>" class="fw-medium text-reset"><?php echo e($s->name); ?></a><div class="small text-secondary"><?php echo e($s->email); ?></div></td>
                    <td><?php echo e($s->phone); ?></td>
                    <td class="small text-secondary"><?php echo e(\Illuminate\Support\Str::limit($s->institution, 40)); ?></td>
                    <td><span class="badge bg-secondary-lt"><?php echo e($s->enrollments_count); ?></span></td>
                    <td><span class="badge bg-secondary-lt"><?php echo e($s->orders_count); ?></span></td>
                    <td><span class="badge bg-secondary-lt"><?php echo e($s->attempts_count); ?></span></td>
                    <td><span class="badge <?php echo e(status_badge($s->status)); ?>"><?php echo e($s->status); ?></span></td>
                    <td class="small text-secondary"><?php echo e(dhaka_date($s->created_at)); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="text-center text-secondary py-5">No students found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($students->hasPages()): ?>
        <div class="card-footer d-flex"><p class="m-0 text-secondary"><?php echo e($students->total()); ?> students</p><div class="ms-auto"><?php echo e($students->links()); ?></div></div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\students\index.blade.php ENDPATH**/ ?>