<?php $__env->startSection('title', 'Activity logs'); ?>
<?php $__env->startSection('pretitle', 'Governance'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="<?php echo e(request()->fullUrlWithQuery(['action' => null])); ?>" class="btn <?php echo e(request('action') ? '' : 'active'); ?>">All</a>
            <?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['action' => $k])); ?>" class="btn <?php echo e(request('action') === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2">
            <?php if(request('action')): ?><input type="hidden" name="action" value="<?php echo e(request('action')); ?>"><?php endif; ?>
            <input class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search description" style="max-width:260px">
            <select name="user" class="form-select w-auto" data-autosubmit><option value="">All staff</option><?php $__currentLoopData = $staff; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('user') == $id): echo 'selected'; endif; ?>><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <input type="date" name="from" value="<?php echo e(request('from')); ?>" class="form-control w-auto">
            <input type="date" name="to" value="<?php echo e(request('to')); ?>" class="form-control w-auto">
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>When (Dhaka)</th><th>Who</th><th>Action</th><th>What happened</th><th>Record</th><th>IP</th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td class="small text-nowrap"><?php echo e(dhaka_time($l->created_at)); ?></td>
                    <td class="small"><?php echo e($l->user?->name ?? 'System / guest'); ?></td>
                    <td><span class="badge bg-secondary-lt"><?php echo e($l->action); ?></span></td>
                    <td class="small"><?php echo e($l->description); ?>

                        <?php if($l->properties): ?><details class="mt-1"><summary class="text-secondary">Details</summary><pre class="small mb-0 mt-1" style="white-space:pre-wrap"><?php echo e(json_encode($l->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)); ?></pre></details><?php endif; ?>
                    </td>
                    <td class="small text-secondary"><?php echo e($l->subjectLabel()); ?></td>
                    <td class="small text-secondary font-monospace"><?php echo e($l->ip); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="6" class="text-center text-secondary py-5">No activity recorded.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($logs->hasPages()): ?><div class="card-footer"><?php echo e($logs->links()); ?></div><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\activity.blade.php ENDPATH**/ ?>