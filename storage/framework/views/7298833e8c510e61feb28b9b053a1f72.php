<?php if(session('success')): ?>
    <div class="alert alert-success alert-dismissible" role="alert">
        <div class="d-flex gap-2 align-items-center"><?php echo icon('check-circle'); ?> <div><?php echo e(session('success')); ?></div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
    </div>
<?php endif; ?>
<?php if(session('error')): ?>
    <div class="alert alert-danger alert-dismissible" role="alert">
        <div class="d-flex gap-2 align-items-center"><?php echo icon('alert'); ?> <div><?php echo e(session('error')); ?></div></div>
        <a class="btn-close" data-bs-dismiss="alert" aria-label="Close"></a>
    </div>
<?php endif; ?>
<?php if($errors->any()): ?>
    <div class="alert alert-danger" role="alert">
        <div class="fw-semibold mb-1">Please fix the following:</div>
        <ul class="mb-0 ps-3">
            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($error); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\partials\alerts.blade.php ENDPATH**/ ?>