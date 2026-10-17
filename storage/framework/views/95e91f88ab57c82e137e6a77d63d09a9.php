<?php $__env->startSection('title', 'Reports'); ?>
<?php $__env->startSection('pretitle', 'Governance'); ?>
<?php $__env->startSection('actions'); ?>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card mb-3">
    <div class="card-body">
        <div class="filter-chips mb-3">
            <?php $__currentLoopData = $reports; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['report' => $k])); ?>" class="btn <?php echo e($report === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="report" value="<?php echo e($report); ?>">
            <label class="text-secondary small">From</label><input type="date" name="from" value="<?php echo e($from->toDateString()); ?>" class="form-control w-auto">
            <label class="text-secondary small">To</label><input type="date" name="to" value="<?php echo e($to->toDateString()); ?>" class="form-control w-auto">
            <?php if(in_array($report, ['enrollments', 'sales', 'stock'], true)): ?>
                <select name="category" class="form-select w-auto"><option value="">All categories</option><?php $__currentLoopData = $report === 'enrollments' ? $courseCats : $bookCats; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('category') == $id): echo 'selected'; endif; ?>><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <?php endif; ?>
            <?php if($report === 'payments'): ?>
                <select name="status" class="form-select w-auto"><option value="">Any status</option><?php $__currentLoopData = ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(request('status') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                <select name="method" class="form-select w-auto"><option value="">Any method</option><?php $__currentLoopData = \App\Models\PaymentMethod::orderBy('sort_order')->pluck('name', 'code')->put('cod', 'Cash on delivery'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(request('method') === $k): echo 'selected'; endif; ?>><?php echo e($l); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <?php endif; ?>
            <button class="btn btn-primary">Run report</button>
            <span class="text-secondary small ms-2">More detailed exports with status and category filters are on each list screen (Enrollments, Orders, Students, Inquiries, Resources).</span>
        </form>
    </div>
</div>

<?php if($summary): ?>
    <div class="row row-cards mb-3">
        <?php $__currentLoopData = $summary; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="col-sm-4 col-lg-3"><div class="card"><div class="card-body"><div class="kpi-value"><?php echo e($v); ?></div><div class="small text-secondary"><?php echo e($l); ?></div></div></div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h3 class="card-title"><?php echo e($reports[$report]); ?></h3><div class="card-actions small text-secondary"><?php echo e(dhaka_date($from)); ?> to <?php echo e(dhaka_date($to)); ?></div></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><?php $__currentLoopData = $headers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $h): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><th><?php echo e($h); ?></th><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $rows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><?php $__currentLoopData = $row; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $cell): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><td><?php echo e(is_float($cell) ? number_format($cell, 2) : $cell); ?></td><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="<?php echo e(count($headers)); ?>" class="text-center text-secondary py-5">No data in this period.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\reports.blade.php ENDPATH**/ ?>