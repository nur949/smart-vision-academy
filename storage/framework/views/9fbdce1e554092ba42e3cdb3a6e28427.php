<?php $__env->startSection('title', 'Search'); ?>
<?php $__env->startSection('pretitle', $q ? 'Results for "'.$q.'"' : 'Admin search'); ?>

<?php $__env->startSection('content'); ?>
<form method="GET" class="card mb-3"><div class="card-body d-flex gap-2"><input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Name, mobile, enrollment ID, order ID, attempt ID, transaction ID" autofocus><button class="btn btn-primary">Search</button></div></form>
<?php $__empty_1 = true; $__currentLoopData = $results; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="card mb-3">
        <div class="card-header"><h3 class="card-title"><?php echo e($group); ?></h3></div>
        <div class="list-group list-group-flush">
            <?php $__currentLoopData = $items; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$title, $sub, $url]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e($url); ?>" class="list-group-item list-group-item-action"><div class="fw-medium"><?php echo e($title); ?></div><div class="small text-secondary"><?php echo e($sub); ?></div></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <?php if(mb_strlen($q) >= 2): ?><div class="card"><div class="card-body text-secondary text-center py-5">Nothing found.</div></div><?php endif; ?>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/admin/search.blade.php ENDPATH**/ ?>