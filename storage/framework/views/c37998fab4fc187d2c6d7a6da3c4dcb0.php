<?php $__env->startSection('title', 'Reset password'); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>Forgot your password?</h1>
        <p class="sub">Enter the email on your account and we will send a reset link.</p>
        <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php if(session('status')): ?><div class="alert alert-ok"><?php echo e(session('status')); ?></div><?php endif; ?>
        <form method="POST" action="<?php echo e(route('password.email')); ?>">
            <?php echo csrf_field(); ?>
            <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus></div>
            <button class="btn btn-primary btn-block btn-lg">Send reset link</button>
        </form>
        <p class="auth-alt">No email on your account? Call <?php echo e(setting('phone', 'our support team')); ?> with your registered mobile number.</p>
    </div>
    <?php echo $__env->make('site.partials.auth-art', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\auth\forgot.blade.php ENDPATH**/ ?>