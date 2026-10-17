<?php $__env->startSection('title', 'Enrollments'); ?>
<?php $__env->startSection('pretitle', 'Coaching'); ?>
<?php $__env->startSection('actions'); ?>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
        </div>
    </div>
    <a href="<?php echo e(route('admin.enrollments.create')); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> Manual enrollment</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="<?php echo e(request()->fullUrlWithQuery(['status' => null, 'page' => null])); ?>" class="btn <?php echo e(request('status') ? '' : 'active'); ?>">All</a>
            <?php $__currentLoopData = \App\Models\Enrollment::STATUSES; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(request()->fullUrlWithQuery(['status' => $k, 'page' => null])); ?>" class="btn <?php echo e(request('status') === $k ? 'active' : ''); ?>"><?php echo e($label); ?> <span class="opacity-75"><?php echo e($counts[$k] ?? 0); ?></span></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <?php if(request('status')): ?><input type="hidden" name="status" value="<?php echo e(request('status')); ?>"><?php endif; ?>
            <div class="input-icon" style="min-width:260px">
                <span class="input-icon-addon"><?php echo icon('search'); ?></span>
                <input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="ID, name, phone, transaction ID">
            </div>
            <select name="course" class="form-select w-auto" data-autosubmit>
                <option value="">All courses</option>
                <?php $__currentLoopData = $courses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('course') == $id): echo 'selected'; endif; ?>><?php echo e(\Illuminate\Support\Str::limit($t, 45)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <select name="method" class="form-select w-auto" data-autosubmit>
                <option value="">All methods</option>
                <?php $__currentLoopData = $methods; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($code); ?>" <?php if(request('method') === $code): echo 'selected'; endif; ?>><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
            <input type="date" name="from" value="<?php echo e(request('from')); ?>" class="form-control w-auto" title="From">
            <input type="date" name="to" value="<?php echo e(request('to')); ?>" class="form-control w-auto" title="To">
            <button class="btn btn-outline-secondary">Apply</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Enrollment</th><th>Student</th><th>Course / batch</th><th>Payment</th><th>Status</th><th>Applied</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><code><?php echo e($e->enrollment_no); ?></code></td>
                    <td><div class="fw-medium"><?php echo e($e->user?->name); ?></div><div class="small text-secondary"><?php echo e($e->user?->phone); ?></div></td>
                    <td><div><?php echo e(\Illuminate\Support\Str::limit($e->course?->title, 40)); ?></div><div class="small text-secondary"><?php echo e($e->batch?->name ?? 'No batch yet'); ?></div></td>
                    <td><div><?php echo e(money($e->amount)); ?> <span class="text-secondary small"><?php echo e(strtoupper((string) $e->payment_method)); ?></span></div><div class="small text-secondary font-monospace"><?php echo e($e->transaction_id); ?></div></td>
                    <td><span class="badge <?php echo e(status_badge($e->isExpired() && $e->status === 'approved' ? 'expired' : $e->status)); ?>"><?php echo e($e->statusLabel()); ?></span></td>
                    <td class="small text-secondary text-nowrap"><?php echo e(dhaka_time($e->created_at)); ?></td>
                    <td><a href="<?php echo e(route('admin.enrollments.show', $e)); ?>" class="btn btn-sm <?php echo e(in_array($e->status, ['pending', 'correction']) ? 'btn-primary' : 'btn-outline-primary'); ?>"><?php echo e(in_array($e->status, ['pending', 'correction']) ? 'Verify' : 'Open'); ?></a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="7" class="text-center text-secondary py-5">No enrollments match.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($items->hasPages()): ?>
        <div class="card-footer d-flex align-items-center"><p class="m-0 text-secondary"><?php echo e($items->total()); ?> enrollments</p><div class="ms-auto"><?php echo e($items->links()); ?></div></div>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\enrollments\index.blade.php ENDPATH**/ ?>