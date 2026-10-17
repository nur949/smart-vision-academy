<?php $__env->startSection('title', 'Marking and results'); ?>
<?php $__env->startSection('pretitle', 'Examination'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="<?php echo e(request()->fullUrlWithQuery(['status' => null])); ?>" class="btn <?php echo e(request('status') ? '' : 'active'); ?>">All submitted</a>
            <a href="<?php echo e(request()->fullUrlWithQuery(['status' => 'submitted'])); ?>" class="btn <?php echo e(request('status') === 'submitted' ? 'active' : ''); ?>">Waiting for marks <span class="opacity-75"><?php echo e($pending); ?></span></a>
            <a href="<?php echo e(request()->fullUrlWithQuery(['status' => 'marked'])); ?>" class="btn <?php echo e(request('status') === 'marked' ? 'active' : ''); ?>">Marked</a>
        </div>
        <form class="d-flex flex-wrap gap-2" method="GET">
            <?php if(request('status')): ?><input type="hidden" name="status" value="<?php echo e(request('status')); ?>"><?php endif; ?>
            <input type="text" class="form-control" name="q" value="<?php echo e(request('q')); ?>" placeholder="Attempt ID, name, mobile" style="max-width:260px">
            <select name="exam" class="form-select w-auto" data-autosubmit><option value="">All exams</option><?php $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('exam') == $id): echo 'selected'; endif; ?>><?php echo e(\Illuminate\Support\Str::limit($t, 50)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th>Attempt</th><th>Candidate</th><th>Exam</th><th>Marks</th><th>Merit</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><code><?php echo e($a->attempt_code); ?></code></td>
                    <td><?php echo e($a->candidateName()); ?><div class="small text-secondary"><?php echo e($a->candidatePhone()); ?></div></td>
                    <td class="small"><?php echo e(\Illuminate\Support\Str::limit($a->exam?->title, 45)); ?></td>
                    <td><strong><?php echo e((float) $a->final_marks); ?></strong>/<?php echo e((float) $a->total_marks); ?></td>
                    <td><?php echo e($a->merit_position ?? '-'); ?></td>
                    <td><span class="badge <?php echo e(status_badge($a->status)); ?>"><?php echo e(\App\Models\ExamAttempt::STATUSES[$a->status]); ?></span></td>
                    <td class="small text-secondary"><?php echo e(dhaka_time($a->submitted_at)); ?></td>
                    <td><a href="<?php echo e(route('admin.attempts.show', $a)); ?>" class="btn btn-sm <?php echo e($a->status === 'submitted' ? 'btn-primary' : 'btn-outline-secondary'); ?>"><?php echo e($a->status === 'submitted' ? 'Mark' : 'View'); ?></a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="text-center text-secondary py-5">No attempts.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($attempts->hasPages()): ?><div class="card-footer"><?php echo e($attempts->links()); ?></div><?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/attempts/index.blade.php ENDPATH**/ ?>