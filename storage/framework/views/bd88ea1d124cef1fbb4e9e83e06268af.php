<?php $__env->startSection('title', 'Questions'); ?>
<?php $__env->startSection('pretitle', $exam->title); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.exams.edit', $exam)); ?>" class="btn btn-outline-secondary"><?php echo icon('settings'); ?> Settings</a>
    <a href="<?php echo e(route('admin.questions.import', ['exam' => $exam->id])); ?>" class="btn btn-outline-secondary"><?php echo icon('upload'); ?> Import into this exam</a>
    <a href="<?php echo e(route('admin.resource.create', 'questions')); ?>" class="btn btn-outline-secondary" target="_blank" rel="noopener"><?php echo icon('plus'); ?> New question</a>
    <a href="<?php echo e(route('exams.show', $exam->slug)); ?>" target="_blank" rel="noopener" class="btn btn-primary"><?php echo icon('eye'); ?> Preview</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-xl-7">
        <form method="POST" action="<?php echo e(route('admin.exams.questions.update', $exam)); ?>" class="card">
            <?php echo csrf_field(); ?>
            <div class="card-header">
                <h3 class="card-title">In this exam: <?php echo e($exam->questions->count()); ?> questions, <?php echo e($exam->totalMarks()); ?> marks</h3>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th class="w-1">Order</th><th>Question</th><th class="w-1">Marks</th><th class="w-1"></th></tr></thead>
                    <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $exam->questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><input type="number" class="form-control form-control-sm" style="width:70px" name="rows[<?php echo e($q->id); ?>][sort]" value="<?php echo e($q->pivot->sort_order); ?>"></td>
                            <td>
                                <div class="small"><?php echo e(\Illuminate\Support\Str::limit($q->question, 140)); ?></div>
                                <div class="small text-secondary">
                                    <span class="badge bg-secondary-lt"><?php echo e(strtoupper($q->type)); ?></span> <?php echo e($q->subject?->name); ?>

                                    <?php if($q->isMcq()): ?> Answer: <strong><?php echo e($q->correctLetter()); ?></strong><?php endif; ?>
                                </div>
                            </td>
                            <td><input type="number" step="0.01" class="form-control form-control-sm" style="width:80px" name="rows[<?php echo e($q->id); ?>][marks]" value="<?php echo e($q->pivot->marks); ?>" placeholder="<?php echo e((float) $q->marks); ?>"></td>
                            <td class="text-nowrap">
                                <a href="<?php echo e(route('admin.resource.edit', ['questions', $q->id])); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit"><?php echo icon('edit'); ?></a>
                                <button name="remove" value="<?php echo e($q->id); ?>" class="btn btn-sm btn-outline-danger btn-icon" title="Remove from exam"><?php echo icon('x'); ?></button>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr><td colspan="4" class="text-center text-secondary py-5">No questions yet. Pick from the bank on the right, add random questions, or import a spreadsheet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if($exam->questions->isNotEmpty()): ?>
                <div class="card-footer"><button class="btn btn-primary"><?php echo icon('check'); ?> Save order and marks</button> <span class="small text-secondary ms-2">Empty marks use the question's own marks.</span></div>
            <?php endif; ?>
        </form>
    </div>

    <div class="col-xl-5">
        <form method="POST" action="<?php echo e(route('admin.exams.attach', $exam)); ?>" class="card mb-3">
            <?php echo csrf_field(); ?>
            <div class="card-body">
                <div class="form-section-title">Add random questions</div>
                <div class="d-flex gap-2">
                    <input type="number" name="random_count" min="1" max="200" class="form-control" placeholder="How many" style="max-width:120px" required>
                    <select name="random_subject" class="form-select"><option value="">Any subject</option><?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>"><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    <button class="btn btn-outline-primary">Add</button>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Question bank</h3></div>
            <div class="card-body border-bottom">
                <form method="GET" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="<?php echo e(request('q')); ?>" class="form-control" placeholder="Search text" style="max-width:180px">
                    <input type="text" name="topic" value="<?php echo e(request('topic')); ?>" class="form-control" placeholder="Topic" style="max-width:130px">
                    <select name="subject" class="form-select w-auto" data-autosubmit><option value="">All subjects</option><?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('subject') == $id): echo 'selected'; endif; ?>><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    <button class="btn btn-outline-secondary">Filter</button>
                </form>
            </div>
            <form method="POST" action="<?php echo e(route('admin.exams.attach', $exam)); ?>">
                <?php echo csrf_field(); ?>
                <div class="list-group list-group-flush" style="max-height:620px;overflow:auto">
                    <?php $__empty_1 = true; $__currentLoopData = $bank; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $q): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <label class="list-group-item d-flex gap-2">
                            <input type="checkbox" class="form-check-input mt-1" name="question_ids[]" value="<?php echo e($q->id); ?>">
                            <span>
                                <span class="small d-block"><?php echo e(\Illuminate\Support\Str::limit($q->question, 120)); ?></span>
                                <span class="small text-secondary"><?php echo e(strtoupper($q->type)); ?> · <?php echo e($q->subject?->name ?? 'No subject'); ?> <?php echo e($q->topic ? '· '.$q->topic : ''); ?> · <?php echo e((float) $q->marks); ?> mark</span>
                            </span>
                        </label>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="list-group-item text-secondary small">No more matching questions in the bank.</div>
                    <?php endif; ?>
                </div>
                <div class="card-footer d-flex align-items-center gap-2">
                    <label class="form-check m-0"><input type="checkbox" class="form-check-input" data-check-all="question_ids[]"><span class="form-check-label small">Select all on page</span></label>
                    <button class="btn btn-primary ms-auto"><?php echo icon('plus'); ?> Add selected</button>
                </div>
            </form>
            <?php if($bank->hasPages()): ?><div class="card-footer"><?php echo e($bank->links()); ?></div><?php endif; ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\exams\questions.blade.php ENDPATH**/ ?>