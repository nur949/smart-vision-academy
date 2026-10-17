<?php $__env->startSection('title', 'Dynamic QR codes'); ?>
<?php $__env->startSection('pretitle', 'Resources'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>" class="btn btn-outline-secondary"><?php echo icon('download'); ?> Export list</a>
    <a href="<?php echo e(route('admin.import', 'qr')); ?>" class="btn btn-outline-secondary"><?php echo icon('upload'); ?> Bulk import</a>
    <a href="<?php echo e(route('admin.qr.create')); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> New QR code</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="alert alert-info">Print a code once. Change its destination here any time, and every printed copy follows. A general QR never opens paid course content for people who are not enrolled.</div>
<div class="card mb-3">
    <div class="card-body py-3">
        <form class="d-flex flex-wrap gap-2" method="GET">
            <input class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search title or code" style="max-width:260px">
            <select name="book" class="form-select w-auto" data-autosubmit><option value="">All books</option><?php $__currentLoopData = $books; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('book') == $id): echo 'selected'; endif; ?>><?php echo e(\Illuminate\Support\Str::limit($t, 50)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
</div>
<div class="row row-cards">
    <?php $__empty_1 = true; $__currentLoopData = $codes; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body d-flex gap-3">
                    <img src="<?php echo e(route('admin.qr.preview', $c)); ?>" alt="QR <?php echo e($c->code); ?>" class="qr-preview" style="width:110px;height:110px" loading="lazy">
                    <div class="min-w-0">
                        <a href="<?php echo e(route('admin.qr.edit', $c)); ?>" class="fw-semibold text-reset d-block"><?php echo e($c->title); ?></a>
                        <code class="small"><?php echo e($c->code); ?></code> <?php if (! ($c->is_active)): ?><span class="badge bg-red-lt">Inactive</span><?php endif; ?>
                        <div class="small text-secondary mt-1 text-truncate" title="<?php echo e($c->targetLabel()); ?>"><?php echo icon('arrow-right'); ?> <?php echo e($c->targetLabel()); ?></div>
                        <?php if($c->book): ?><div class="small text-secondary text-truncate"><?php echo icon('book'); ?> <?php echo e($c->book->title); ?></div><?php endif; ?>
                        <div class="small mt-1"><strong><?php echo e($c->scan_count); ?></strong> scans</div>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <a href="<?php echo e(route('admin.qr.download', [$c, 'png'])); ?>" class="btn btn-sm btn-outline-secondary">PNG</a>
                    <a href="<?php echo e(route('admin.qr.download', [$c, 'svg'])); ?>" class="btn btn-sm btn-outline-secondary">SVG</a>
                    <a href="<?php echo e(route('admin.qr.edit', $c)); ?>" class="btn btn-sm btn-outline-primary ms-auto">Edit</a>
                </div>
            </div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <div class="col-12"><div class="card"><div class="card-body text-center text-secondary py-5">No QR codes yet. <a href="<?php echo e(route('admin.qr.create')); ?>">Create the first one</a>.</div></div></div>
    <?php endif; ?>
</div>
<?php if($codes->hasPages()): ?><div class="mt-3"><?php echo e($codes->links()); ?></div><?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/qr/index.blade.php ENDPATH**/ ?>