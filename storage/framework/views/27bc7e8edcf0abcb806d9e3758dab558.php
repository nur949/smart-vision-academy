<?php $__env->startSection('title', __('Sign in or create an account')); ?>
<?php $__env->startPush('robots'); ?><meta name="robots" content="noindex"><?php $__env->stopPush(); ?>

<?php $__env->startSection('content'); ?>
<section class="ta">
    <div class="container ta-grid">
        <div class="ta-welcome">
            <h1><?php echo e(__('Welcome to :site', ['site' => __(setting('site_name', 'Smart Vision Academy'))])); ?></h1>
            <p><?php echo e(__('One account for classes, MCQ practice, exams, results and book orders.')); ?></p>
            <ul>
                <li><?php echo icon('play-circle'); ?> <?php echo e(__('Live and recorded classes with lecture sheets')); ?></li>
                <li><?php echo icon('pen'); ?> <?php echo e(__('Free MCQ practice with explanations')); ?></li>
                <li><?php echo icon('trophy'); ?> <?php echo e(__('Model tests with a leaderboard')); ?></li>
                <li><?php echo icon('cart'); ?> <?php echo e(__('Books delivered across Bangladesh')); ?></li>
            </ul>
            <div class="ta-art" aria-hidden="true">
                <?php if(setting('hero_image')): ?><img src="<?php echo e(media(setting('hero_image'))); ?>" alt="" width="420" height="320" loading="lazy"><?php endif; ?>
                <span class="ta-chip"><?php echo icon('shield-check'); ?> <?php echo e(__('Secure sign in')); ?></span>
            </div>
        </div>

        <div class="ta-card">
            <?php echo $__env->make('site.partials.errors', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php if(session('status')): ?><div class="alert alert-info"><?php echo e(session('status')); ?></div><?php endif; ?>

            <?php if($step === 'identify'): ?>
                <h2><?php echo e(__('Sign in or create an account')); ?></h2>
                <form method="POST" action="<?php echo e(route('auth.identify')); ?>">
                    <?php echo csrf_field(); ?>
                    <label for="identifier"><?php echo e(__('Email or phone number')); ?> <span class="req">*</span></label>
                    <input class="input ta-input" id="identifier" name="identifier" value="<?php echo e(old('identifier')); ?>" required autofocus autocomplete="username" placeholder="01XXXXXXXXX">
                    <button class="tbtn tbtn-green ta-btn"><?php echo e(__('Continue')); ?> <?php echo icon('arrow-right'); ?></button>
                </form>
                <p class="ta-note"><?php echo e(__('By continuing you agree to our')); ?> <a href="<?php echo e(route('page', 'terms')); ?>"><?php echo e(__('Terms and conditions')); ?></a> <?php echo e(__('and')); ?> <a href="<?php echo e(route('page', 'privacy-policy')); ?>"><?php echo e(__('Privacy policy')); ?></a>.</p>
            <?php else: ?>
                <div class="ta-who">
                    <span class="ic"><?php echo icon($state['type'] === 'email' ? 'mail' : 'phone'); ?></span>
                    <span><small><?php echo e($state['exists'] ? __('Signing in as') : __('Creating an account for')); ?></small><strong><?php echo e($state['value']); ?></strong></span>
                    <a href="<?php echo e(route('auth.restart')); ?>"><?php echo e(__('Change')); ?></a>
                </div>

                <?php if($step === 'otp'): ?>
                    <h2><?php echo e(__('Enter the code')); ?></h2>
                    <p class="ta-sub"><?php echo e(__('We sent a 6-digit code to your phone. It expires in :min minutes.', ['min' => num(5)])); ?></p>
                    <form method="POST" action="<?php echo e(route('auth.otp')); ?>">
                        <?php echo csrf_field(); ?>
                        <label for="code"><?php echo e(__('6-digit code')); ?></label>
                        <input class="input ta-input ta-code" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="••••••">
                        <button class="tbtn tbtn-green ta-btn"><?php echo e(__('Verify and continue')); ?> <?php echo icon('arrow-right'); ?></button>
                    </form>
                    <form method="POST" action="<?php echo e(route('auth.otp.resend')); ?>" class="ta-resend"><?php echo csrf_field(); ?><button><?php echo e(__('Send the code again')); ?></button></form>
                <?php elseif($step === 'password'): ?>
                    <h2><?php echo e(__('Enter your password')); ?></h2>
                    <form method="POST" action="<?php echo e(route('auth.password')); ?>">
                        <?php echo csrf_field(); ?>
                        <label for="password"><?php echo e(__('Password')); ?></label>
                        <input type="password" class="input ta-input" id="password" name="password" required autofocus autocomplete="current-password">
                        <div class="ta-row"><label class="check"><input type="checkbox" name="remember" value="1" checked> <span><?php echo e(__('Keep me logged in')); ?></span></label><a href="<?php echo e(route('password.request')); ?>"><?php echo e(__('Forgot password?')); ?></a></div>
                        <button class="tbtn tbtn-green ta-btn"><?php echo e(__('Sign in')); ?> <?php echo icon('arrow-right'); ?></button>
                    </form>
                <?php else: ?>
                    <h2><?php echo e(__('Create your account')); ?></h2>
                    <p class="ta-sub"><?php echo e(__('Just a few details and you are in.')); ?></p>
                    <form method="POST" action="<?php echo e(route('auth.complete')); ?>">
                        <?php echo csrf_field(); ?>
                        <label for="name"><?php echo e(__('Your full name')); ?> <span class="req">*</span></label>
                        <input class="input ta-input" id="name" name="name" value="<?php echo e(old('name')); ?>" required autofocus autocomplete="name">
                        <?php if($state['type'] === 'email'): ?>
                            <label for="phone"><?php echo e(__('Mobile number')); ?> <span class="req">*</span></label>
                            <input class="input ta-input" id="phone" name="phone" value="<?php echo e(old('phone')); ?>" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX">
                        <?php endif; ?>
                        <?php if(empty($state['verified'])): ?>
                            <label for="password"><?php echo e(__('Password')); ?> <span class="req">*</span></label>
                            <input type="password" class="input ta-input" id="password" name="password" required autocomplete="new-password">
                            <label for="password_confirmation"><?php echo e(__('Confirm password')); ?> <span class="req">*</span></label>
                            <input type="password" class="input ta-input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                            <p class="ta-hint"><?php echo e(__('At least 8 characters with letters and numbers.')); ?></p>
                        <?php endif; ?>
                        <button class="tbtn tbtn-green ta-btn"><?php echo e(__('Create account')); ?> <?php echo icon('arrow-right'); ?></button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/site/auth/login.blade.php ENDPATH**/ ?>