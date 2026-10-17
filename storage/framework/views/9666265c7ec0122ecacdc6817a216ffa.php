<?php $__env->startSection('title', 'Import questions'); ?>
<?php $__env->startSection('pretitle', 'Question bank'); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.resource.index', 'questions')); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Question bank</a>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="<?php echo e(route('admin.questions.import.store')); ?>" enctype="multipart/form-data" class="card">
            <?php echo csrf_field(); ?>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Excel or CSV file <span class="text-danger">*</span></label><input type="file" name="file" class="form-control" accept=".xlsx,.csv" required></div>
                <div class="mb-3"><label class="form-label">Default subject</label>
                    <select name="subject_id" class="form-select"><option value="">Use the subject column</option><?php $__currentLoopData = $subjects; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>"><?php echo e($n); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                    <div class="form-hint">Used when a row has no subject. New subject names in the file are created automatically.</div>
                </div>
                <div class="mb-3"><label class="form-label">Also add to exam</label>
                    <select name="exam_id" class="form-select"><option value="">Bank only</option><?php $__currentLoopData = $exams; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $id => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($id); ?>" <?php if(request('exam') == $id): echo 'selected'; endif; ?>><?php echo e($t); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary"><?php echo icon('upload'); ?> Import</button></div>
        </form>
        <?php if(session('import_errors')): ?>
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title text-danger">Skipped rows</h3></div>
                <ul class="list-group list-group-flush"><?php $__currentLoopData = session('import_errors'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $err): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li class="list-group-item small"><?php echo e($err); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">File format</h3></div>
            <div class="card-body">
                <p>First row must be the headers below. Bangla, English and mixed text work. Save CSV files as <strong>UTF-8</strong>.</p>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered small">
                        <tr><th>type</th><td><code>mcq</code> or <code>written</code></td></tr>
                        <tr><th>subject</th><td>Subject name</td></tr>
                        <tr><th>topic</th><td>Optional topic</td></tr>
                        <tr><th>question</th><td>Question text</td></tr>
                        <tr><th>option_a ... option_e</th><td>MCQ options (at least two)</td></tr>
                        <tr><th>answer</th><td><code>A</code>, <code>B</code>, <code>C</code>, <code>D</code> (or 1 to 4, or ক খ গ ঘ)</td></tr>
                        <tr><th>marks</th><td>Default 1</td></tr>
                        <tr><th>explanation</th><td>Optional</td></tr>
                        <tr><th>difficulty</th><td><code>easy</code>, <code>medium</code> or <code>hard</code></td></tr>
                    </table>
                </div>
                <div class="btn-list">
                    <a href="<?php echo e(route('admin.questions.template')); ?>" class="btn btn-outline-primary"><?php echo icon('download'); ?> Excel template</a>
                    <a href="<?php echo e(route('admin.questions.template', ['format' => 'csv'])); ?>" class="btn btn-outline-secondary"><?php echo icon('download'); ?> CSV template</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/questions/import.blade.php ENDPATH**/ ?>