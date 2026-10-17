<?php $__env->startSection('title', 'Create account'); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="sub">One account for courses, tests and book orders. Works on the app too.</p>
        <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="POST" action="<?php echo e(route('register.submit')); ?>">
            <?php echo csrf_field(); ?>
            <div class="field"><label for="name">Full name <span class="req">*</span></label><input class="input" id="name" name="name" value="<?php echo e(old('name')); ?>" required autocomplete="name"></div>
            <div class="field"><label for="phone">Mobile number <span class="req">*</span></label><input class="input" id="phone" name="phone" value="<?php echo e(old('phone')); ?>" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint">You will log in with this number.</div></div>
            <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="<?php echo e(old('email')); ?>" autocomplete="email"><div class="hint">Recommended. Needed to reset a forgotten password.</div></div>
            <div class="form-row">
                <div class="field"><label for="password">Password <span class="req">*</span></label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">Confirm <span class="req">*</span></label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            </div>
            <div class="hint" style="margin-top:-.6rem;margin-bottom:1rem">At least 8 characters with letters and numbers.</div>
            <label class="check mb-3"><input type="checkbox" name="agree" value="1" required <?php if(old('agree')): echo 'checked'; endif; ?>> <span>I agree to the <a href="<?php echo e(route('page', 'terms')); ?>" target="_blank">terms</a> and <a href="<?php echo e(route('page', 'privacy-policy')); ?>" target="_blank">privacy policy</a>.</span></label>
            <button class="btn btn-accent btn-block btn-lg">Create account</button>
        </form>
        <p class="auth-alt">Already registered? <a href="<?php echo e(route('login')); ?>">Log in</a></p>
    </div>
    <?php echo $__env->make('site.partials.auth-art', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\site\auth\register.blade.php ENDPATH**/ ?>