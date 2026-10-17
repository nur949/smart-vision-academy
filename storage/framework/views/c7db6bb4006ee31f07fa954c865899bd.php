<?php $__env->startSection('title', 'Results and merit list'); ?>
<?php $__env->startSection('pretitle', $exam->title); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.exams.edit', $exam)); ?>" class="btn btn-outline-secondary"><?php echo icon('settings'); ?> Settings</a>
    <a href="<?php echo e(route('admin.exams.results', [$exam, 'recalc' => 1])); ?>" class="btn btn-outline-secondary"><?php echo icon('refresh'); ?> Recalculate merit</a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><?php echo icon('download'); ?> Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'xlsx'])); ?>">Excel (.xlsx)</a>
            <a class="dropdown-item" href="<?php echo e(request()->fullUrlWithQuery(['export' => 'csv'])); ?>">CSV</a>
        </div>
    </div>
    <form method="POST" action="<?php echo e(route('admin.exams.publish', $exam)); ?>" <?php if(! $exam->result_published_at && $stats['pending']): ?> data-confirm="<?php echo e($stats['pending']); ?> written attempts are not marked yet. Publish anyway?" <?php endif; ?>><?php echo csrf_field(); ?>
        <?php if($exam->result_published_at): ?>
            <input type="hidden" name="publish" value="0">
            <button class="btn btn-outline-danger">Hide results</button>
        <?php else: ?>
            <input type="hidden" name="publish" value="1"><input type="hidden" name="force" value="1">
            <button class="btn btn-primary"><?php echo icon('send'); ?> Publish results and merit</button>
        <?php endif; ?>
    </form>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards mb-3">
    <?php $__currentLoopData = [['Candidates', $stats['count'], 'users'], ['Average marks', $stats['avg'], 'chart'], ['Highest', $stats['top'], 'trophy'], ['Passed', $stats['pass'], 'check-circle'], ['Waiting for marks', $stats['pending'], 'pen']]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$l, $val, $ic]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <div class="col-6 col-md">
            <div class="card stat-card"><div class="card-body d-flex gap-3 align-items-center"><span class="stat-icon"><?php echo icon($ic); ?></span><div><div class="kpi-value"><?php echo e($val); ?></div><div class="small text-secondary"><?php echo e($l); ?></div></div></div></div>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="alert <?php echo e($exam->resultsReleased() ? 'alert-success' : 'alert-warning'); ?>">
    <?php if($exam->result_mode === 'instant'): ?>
        Results show to candidates right after submitting<?php echo e($exam->hasWritten() ? ' (written parts after marking)' : ''); ?>.
    <?php elseif($exam->result_published_at): ?>
        Results were published on <?php echo e(dhaka_time($exam->result_published_at)); ?>.
    <?php else: ?>
        Results are hidden until you publish them.
    <?php endif; ?>
    Ranking: final marks, then fewer wrong answers, then shorter time. You can adjust positions below after review.
</div>

<form method="POST" action="<?php echo e(route('admin.exams.merit', $exam)); ?>" class="card">
    <?php echo csrf_field(); ?>
    <?php if($batches->isNotEmpty()): ?>
        <div class="card-body border-bottom py-2">
            <div class="filter-chips">
                <a href="<?php echo e(request()->fullUrlWithQuery(['batch' => null])); ?>" class="btn <?php echo e(request('batch') ? '' : 'active'); ?>">All batches</a>
                <?php $__currentLoopData = $batches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(request()->fullUrlWithQuery(['batch' => $id])); ?>" class="btn <?php echo e(request('batch') == $id ? 'active' : ''); ?>"><?php echo e($n); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
        </div>
    <?php endif; ?>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th class="w-1">Merit</th><th>Candidate</th><th>Attempt</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Negative</th><th>Written</th><th>Final</th><th>%</th><th>Time</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr>
                    <td><input type="number" class="form-control form-control-sm" style="width:70px" name="merit[<?php echo e($a->id); ?>]" value="<?php echo e($a->merit_position); ?>"></td>
                    <td><div class="fw-medium"><?php echo e($a->candidateName()); ?></div><div class="small text-secondary"><?php echo e($a->candidatePhone()); ?> <?php if (! ($a->user_id)): ?><span class="badge bg-secondary-lt">Guest</span><?php endif; ?></div></td>
                    <td><code class="small"><?php echo e($a->attempt_code); ?></code></td>
                    <td class="text-green"><?php echo e($a->correct); ?></td>
                    <td class="text-red"><?php echo e($a->wrong); ?></td>
                    <td><?php echo e($a->unanswered); ?></td>
                    <td>-<?php echo e((float) $a->negative_marks); ?></td>
                    <td><?php echo e((float) $a->written_marks); ?></td>
                    <td><strong><?php echo e((float) $a->final_marks); ?></strong><span class="text-secondary">/<?php echo e((float) $a->total_marks); ?></span></td>
                    <td><?php echo e((float) $a->percentage); ?></td>
                    <td class="small text-nowrap"><?php echo e($a->durationLabel()); ?></td>
                    <td><span class="badge <?php echo e(status_badge($a->status)); ?>"><?php echo e(\App\Models\ExamAttempt::STATUSES[$a->status]); ?></span><?php if($a->passed !== null): ?><span class="badge <?php echo e($a->passed ? 'bg-green-lt' : 'bg-red-lt'); ?> ms-1"><?php echo e($a->passed ? 'Pass' : 'Fail'); ?></span><?php endif; ?></td>
                    <td><a href="<?php echo e(route('admin.attempts.show', $a)); ?>" class="btn btn-sm <?php echo e($a->status === 'submitted' ? 'btn-primary' : 'btn-outline-secondary'); ?>"><?php echo e($a->status === 'submitted' ? 'Mark' : 'View'); ?></a></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="13" class="text-center text-secondary py-5">No submitted attempts yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($attempts->isNotEmpty()): ?>
        <div class="card-footer"><button class="btn btn-outline-primary"><?php echo icon('check'); ?> Save merit positions</button></div>
    <?php endif; ?>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\exams\results.blade.php ENDPATH**/ ?>