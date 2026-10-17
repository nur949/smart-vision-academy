<?php $__env->startSection('title', 'Exams and model tests'); ?>
<?php $__env->startSection('pretitle', 'Examination'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>" class="btn btn-outline-secondary"><?php echo icon('download'); ?> Export</a>
    <a href="<?php echo e(route('admin.questions.import')); ?>" class="btn btn-outline-secondary"><?php echo icon('upload'); ?> Import questions</a>
    <a href="<?php echo e(route('admin.exams.create')); ?>" class="btn btn-primary"><?php echo icon('plus'); ?> New exam</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <div class="input-icon" style="min-width:260px"><span class="input-icon-addon"><?php echo icon('search'); ?></span><input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Search exams"></div>
            <div class="filter-chips">
                <a href="<?php echo e(request()->fullUrlWithQuery(['access' => null])); ?>" class="btn <?php echo e(request('access') ? '' : 'active'); ?>">All</a>
                <?php $__currentLoopData = \App\Models\Exam::ACCESS; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['access' => $k])); ?>" class="btn <?php echo e(request('access') === $k ? 'active' : ''); ?>"><?php echo e($l); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Exam</th><th>Type</th><th>Access</th><th>Questions</th><th>Duration</th><th>Attempts</th><th>Status</th><th>Result</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $x): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><a href="<?php echo e(route('admin.exams.edit', $x)); ?>" class="fw-medium text-reset"><?php echo e($x->title); ?></a><div class="small text-secondary"><?php echo e($x->course?->title); ?></div></td>
                    <td><span class="badge bg-secondary-lt"><?php echo e(\App\Models\Exam::TYPES[$x->type]); ?></span></td>
                    <td class="small"><?php echo e(\App\Models\Exam::ACCESS[$x->access]); ?></td>
                    <td><span class="badge <?php echo e($x->questions_count ? 'bg-teal-lt' : 'bg-red-lt'); ?>"><?php echo e($x->questions_count); ?></span></td>
                    <td class="small"><?php echo e($x->duration_minutes); ?> min</td>
                    <td><?php echo e($x->attempts_count); ?></td>
                    <td><span class="badge <?php echo e(['Live' => 'bg-green-lt', 'Upcoming' => 'bg-blue-lt', 'Ended' => 'bg-secondary-lt', 'Inactive' => 'bg-red-lt'][$x->statusLabel()]); ?>"><?php echo e($x->statusLabel()); ?></span></td>
                    <td class="small"><?php echo e($x->result_mode === 'instant' ? 'Instant' : ($x->result_published_at ? 'Published' : 'Not published')); ?></td>
                    <td class="text-nowrap">
                        <div class="btn-list flex-nowrap">
                            <a href="<?php echo e(route('admin.exams.questions', $x)); ?>" class="btn btn-sm btn-outline-secondary">Questions</a>
                            <a href="<?php echo e(route('admin.exams.results', $x)); ?>" class="btn btn-sm btn-outline-secondary">Results</a>
                            <a href="<?php echo e(route('exams.show', $x->slug)); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Open"><?php echo icon('eye'); ?></a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="9" class="text-center text-secondary py-5">No exams yet. <a href="<?php echo e(route('admin.exams.create')); ?>">Create the first one</a>.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($exams->hasPages()): ?><div class="card-footer"><?php echo e($exams->links()); ?></div><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\exams\index.blade.php ENDPATH**/ ?>