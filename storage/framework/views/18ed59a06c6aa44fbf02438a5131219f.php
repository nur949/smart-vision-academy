<?php if($errors->any()): ?>
    <div class="alert alert-error" role="alert">
        <strong>Please check the form.</strong>
        <ul><?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $e): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li><?php echo e($e); ?></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
    </div>
<?php endif; ?>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/partials/errors.blade.php ENDPATH**/ ?>