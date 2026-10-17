<?php $__env->startSection('title', 'My profile and security'); ?>

<?php $__env->startSection('content'); ?>
<div class="row row-cards">
    <div class="col-lg-7">
        <form method="POST" action="<?php echo e(route('admin.profile.update')); ?>" enctype="multipart/form-data" class="card">
            <?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
            <div class="card-header"><h3 class="card-title">Profile</h3></div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3"><label class="form-label">Name</label><input class="form-control" name="name" value="<?php echo e(old('name', $user->name)); ?>" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Designation</label><input class="form-control" name="designation" value="<?php echo e(old('designation', $user->designation)); ?>"></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo e(old('email', $user->email)); ?>" required></div>
                    <div class="col-md-6 mb-3"><label class="form-label">Mobile</label><input class="form-control" name="phone" value="<?php echo e(old('phone', $user->phone)); ?>"></div>
                    <div class="col-12 mb-3"><label class="form-label">Short bio</label><textarea class="form-control" name="bio" rows="3"><?php echo e(old('bio', $user->bio)); ?></textarea></div>
                    <div class="col-12 mb-3"><label class="form-label">Photo</label><input type="file" class="form-control" name="avatar" accept="image/*"></div>
                </div>
                <div class="form-section-title mt-2">Change password</div>
                <div class="row">
                    <div class="col-md-4 mb-3"><label class="form-label">Current password</label><input type="password" class="form-control" name="current_password" autocomplete="current-password"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="password" autocomplete="new-password"></div>
                    <div class="col-md-4 mb-3"><label class="form-label">Repeat new password</label><input type="password" class="form-control" name="password_confirmation" autocomplete="new-password"></div>
                </div>
                <div class="form-hint">At least 10 characters with upper and lower case letters and a number.</div>
            </div>
            <div class="card-footer"><button class="btn btn-primary"><?php echo icon('check'); ?> Save profile</button></div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Two-step verification</h3></div>
            <div class="card-body">
                <?php if($user->hasTwoFactor()): ?>
                    <p class="text-success d-flex gap-2 align-items-center"><?php echo icon('shield-check'); ?> On since <?php echo e(dhaka_time($user->two_factor_confirmed_at)); ?></p>
                    <form method="POST" action="<?php echo e(route('admin.2fa.disable')); ?>" data-confirm="Turn off two-step verification?">
                        <?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?>
                        <label class="form-label">Confirm with your password</label>
                        <input type="password" class="form-control mb-3" name="current_password" required>
                        <button class="btn btn-outline-danger">Turn off</button>
                    </form>
                <?php else: ?>
                    <p class="text-secondary">Protect this account with a code from Google Authenticator, Microsoft Authenticator or Authy.</p>
                    <ol class="small text-secondary ps-3">
                        <li>Scan this QR code with the app.</li>
                        <li>Enter the 6-digit code the app shows.</li>
                    </ol>
                    <div class="text-center mb-3"><img src="<?php echo e($setup['qr']); ?>" alt="Authenticator QR code" class="qr-preview"></div>
                    <div class="small text-secondary text-center mb-3">Or type this key: <code><?php echo e(trim(chunk_split($setup['secret'], 4, ' '))); ?></code></div>
                    <form method="POST" action="<?php echo e(route('admin.2fa.enable')); ?>" class="d-flex gap-2">
                        <?php echo csrf_field(); ?>
                        <input type="text" inputmode="numeric" maxlength="6" class="form-control font-monospace" name="code" placeholder="123456" required>
                        <button class="btn btn-primary">Turn on</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
        <div class="card mt-3">
            <div class="card-body small text-secondary">
                Role: <strong class="text-body"><?php echo e($user->roleLabel()); ?></strong><br>
                Last sign in: <?php echo e($user->last_login_at ? dhaka_time($user->last_login_at) : 'First session'); ?>

            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.admin', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\profile.blade.php ENDPATH**/ ?>