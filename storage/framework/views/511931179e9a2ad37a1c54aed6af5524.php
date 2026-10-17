<?php $__env->startSection('title', 'Bulk import: '.$def[0]); ?>
<?php $__env->startSection('pretitle', 'Data entry'); ?>

<?php $__env->startSection('content'); ?>
<div class="filter-chips mb-3">
    <?php $__currentLoopData = $types; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(route('admin.import', $k)); ?>" class="btn <?php echo e($k === $type ? 'active' : ''); ?>"><?php echo e($t[0]); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <a href="<?php echo e(route('admin.questions.import')); ?>" class="btn">Exam questions</a>
</div>
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="<?php echo e(route('admin.import.store', $type)); ?>" enctype="multipart/form-data" class="card">
            <?php echo csrf_field(); ?>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Excel or CSV file <span class="text-danger">*</span></label><input type="file" name="file" class="form-control" accept=".xlsx,.csv" required></div>
                <p class="text-secondary small mb-0">Rows are matched by <?php echo e(['courses' => 'course code', 'books' => 'SKU', 'resources' => 'title', 'qr' => 'QR code'][$type]); ?>. Importing the same sheet again updates those records instead of making duplicates. New category and subject names are created automatically.</p>
            </div>
            <div class="card-footer"><button class="btn btn-primary"><?php echo icon('upload'); ?> Import <?php echo e(strtolower($def[0])); ?></button></div>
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
            <div class="card-header"><h3 class="card-title">Columns</h3></div>
            <div class="card-body">
                <p>First row must contain these headers. Bangla and English text both work; save CSV files as UTF-8.</p>
                <div class="d-flex flex-wrap gap-1 mb-3"><?php $__currentLoopData = $def[2]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $col): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><code><?php echo e($col); ?></code><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div>
                <?php if($type === 'courses'): ?><p class="small text-secondary">mode: online, offline or hybrid. deadline: YYYY-MM-DD. benefits: separate with |. programme: name or short name (for example Diploma NSM).</p><?php endif; ?>
                <?php if($type === 'books'): ?><p class="small text-secondary">book_type: <?php echo e(implode(', ', array_keys(\App\Models\Taxonomy::BOOK_TYPES))); ?>. stock: the new total; the change is recorded in the stock ledger.</p><?php endif; ?>
                <?php if($type === 'resources'): ?><p class="small text-secondary">type: <?php echo e(implode(', ', array_keys(\App\Models\Taxonomy::RESOURCE_TYPES))); ?>. access: public, login, course or batch. Upload files afterwards from the resource edit screen.</p><?php endif; ?>
                <?php if($type === 'qr'): ?><p class="small text-secondary">target_type: resource, exam, book, course, page or url. target: the URL slug of the item (for example midwifery-chapter-2-video) or a full web address. Leave code empty to generate one.</p><?php endif; ?>
                <div class="btn-list">
                    <a href="<?php echo e(route('admin.import.template', $type)); ?>" class="btn btn-outline-primary"><?php echo icon('download'); ?> Excel template</a>
                    <a href="<?php echo e(route('admin.import.template', [$type, 'format' => 'csv'])); ?>" class="btn btn-outline-secondary"><?php echo icon('download'); ?> CSV template</a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\import.blade.php ENDPATH**/ ?>