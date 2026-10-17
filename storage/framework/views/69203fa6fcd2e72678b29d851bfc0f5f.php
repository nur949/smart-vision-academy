<?php $__env->startSection('title', 'Choose a new password'); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>Choose a new password</h1>
        <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="POST" action="<?php echo e(route('password.update')); ?>">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="token" value="<?php echo e($token); ?>">
            <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="<?php echo e(old('email', $email)); ?>" required></div>
            <div class="field"><label for="password">New password</label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">Confirm password</label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-primary btn-block btn-lg">Save password</button>
        </form>
    </div>
    <?php echo $__env->make('site.partials.auth-art', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\auth\reset.blade.php ENDPATH**/ ?>