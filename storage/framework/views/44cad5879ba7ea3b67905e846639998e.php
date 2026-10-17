<?php $__env->startSection('title', 'Two-step verification'); ?>
<?php $__env->startSection('form'); ?>
    <h2 class="mb-1">Two-step verification</h2>
    <p class="text-secondary mb-4">Open your authenticator app and enter the 6-digit code for <?php echo e(setting('site_name', 'Smart Vision Academy')); ?>.</p>
    <?php echo $__env->make('admin.partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <form method="POST" action="<?php echo e(route('admin.2fa.verify')); ?>">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
            <label class="form-label" for="code">Code</label>
            <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control form-control-lg text-center font-monospace" id="code" name="code" required autofocus>
        </div>
        <button class="btn btn-primary w-100 justify-content-center">Verify</button>
    </form>
    <form method="POST" action="<?php echo e(route('admin.logout')); ?>" class="text-center mt-3"><?php echo csrf_field(); ?>
        <button class="btn btn-link btn-sm text-secondary">Cancel and sign out</button>
    </form>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin.auth.login', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\auth\two-factor.blade.php ENDPATH**/ ?>