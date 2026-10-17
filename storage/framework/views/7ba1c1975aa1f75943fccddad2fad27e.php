<?php $__env->startSection('title', ($item->exists ? 'Edit ' : 'Add ').strtolower($res['singular'])); ?>
<?php $__env->startSection('pretitle', $res['title']); ?>
<?php $__env->startSection('actions'); ?>
    <a href="<?php echo e(route('admin.resource.index', $res['key'])); ?>" class="btn btn-outline-secondary"><?php echo icon('arrow-left'); ?> Back to list</a>
    <?php if($item->exists): ?>
        <?php $__currentLoopData = $res['row_links'] ?? []; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e(route($l[1], $l[3])); ?>?<?php echo e($l[4]); ?>=<?php echo e($item->id); ?>" class="btn btn-outline-secondary"><?php echo icon($l[2]); ?> <?php echo e($l[0]); ?></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php if(($res['view_url'] ?? null) && $item->slug): ?>
            <a href="<?php echo e(route($res['view_url'], $item->slug)); ?>" target="_blank" rel="noopener" class="btn btn-outline-secondary"><?php echo icon('eye'); ?> View on site</a>
        <?php endif; ?>
    <?php endif; ?>
<?php $__env->stopSection(); ?>

<?php
    $main = collect($res['fields'])->filter(fn ($f) => empty($f['group']));
    $side = collect($res['fields'])->filter(fn ($f) => ! empty($f['group']))->groupBy(fn ($f) => $f['group'], true);
?>

<?php $__env->startSection('content'); ?>
<form method="POST" enctype="multipart/form-data"
      action="<?php echo e($item->exists ? route('admin.resource.update', [$res['key'], $item->id]) : route('admin.resource.store', $res['key'])); ?>">
    <?php echo csrf_field(); ?>
    <?php if($item->exists): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

    <div class="row row-cards">
        <div class="<?php echo e($side->isNotEmpty() ? 'col-lg-8' : 'col-lg-9'); ?>">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <?php $__currentLoopData = $main; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="col-md-<?php echo e($field['col'] ?? 12); ?>">
                                <?php echo $__env->make('admin.partials.field', [
                                    'name' => $name, 'field' => $field, 'value' => $item->{$name},
                                    'locked' => ($l = $field['lock'] ?? null) && $item->exists && $item->{$l},
                                ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            </div>
                            <?php if($name === 'question' && ! empty($res['custom_form'])): ?>
                                <div class="col-12"><?php echo $__env->make($res['custom_form'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
                            <?php endif; ?>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if($side->isNotEmpty()): ?>
            <div class="col-lg-4">
                <?php $__currentLoopData = $side; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $groupName => $fields): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="form-section-title"><?php echo e($groupName); ?></div>
                            <?php $__currentLoopData = $fields; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $field): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php echo $__env->make('admin.partials.field', ['name' => $name, 'field' => $field, 'value' => $item->{$name}], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php if($item->exists): ?>
                    <div class="text-secondary small px-1">Created <?php echo e(dhaka_time($item->created_at)); ?><br>Last updated <?php echo e(dhaka_time($item->updated_at)); ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="sticky-actions mt-3">
        <div class="d-flex gap-2">
            <button class="btn btn-primary"><?php echo icon('check'); ?> <?php echo e($item->exists ? 'Save changes' : 'Create '.strtolower($res['singular'])); ?></button>
            <a href="<?php echo e(route('admin.resource.index', $res['key'])); ?>" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </div>
</form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\resource\form.blade.php ENDPATH**/ ?>