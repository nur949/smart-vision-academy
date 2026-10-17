<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo $__env->yieldContent('title', 'Sign in'); ?> | <?php echo e(setting('site_name', 'Smart Vision Academy')); ?> Admin</title>
    <?php if(icon_url()): ?>
        <link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>">
    <?php else: ?>
        <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="<?php echo e(asset('assets/admin/admin.css')); ?>?v=<?php echo e(filemtime(public_path('assets/admin/admin.css'))); ?>">
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">(function(){var p='system';try{p=localStorage.getItem('sva-admin-theme')||'system';}catch(e){}var d=p==='dark'||(p==='system'&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-bs-theme',d?'dark':'light');})();</script>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <div class="d-flex align-items-center gap-2">
            <?php if(logo_url()): ?>
                <img src="<?php echo e(media(setting('logo_light')) ?: logo_url()); ?>" alt="<?php echo e(setting('site_name')); ?>" style="height:46px;width:auto">
            <?php else: ?>
                <span style="width:44px;height:44px;border-radius:12px;background:#fff;color:#0f2a44;font-weight:800;display:inline-flex;align-items:center;justify-content:center">SVA</span>
                <span class="fw-semibold fs-3"><?php echo e(setting('site_name', 'Smart Vision Academy')); ?></span>
            <?php endif; ?>
        </div>
        <div>
            <h1>Institution, coaching and publications. One control room.</h1>
            <p class="opacity-75 mt-3" style="max-width:420px">Verify payments, run exams, publish results, ship books and keep every action on record.</p>
        </div>
        <div class="small opacity-50">Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener" class="text-white">Fara IT Fusion Ltd.</a></div>
    </div>
    <div class="auth-form">
        <div class="inner">
            <?php $__env->startSection('form'); ?>
                <h2 class="mb-1">Staff sign in</h2>
                <p class="text-secondary mb-4">Use your staff email or mobile number.</p>
                <?php echo $__env->make('admin.partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                <form method="POST" action="<?php echo e(route('admin.login.submit')); ?>" autocomplete="off">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email or mobile</label>
                        <input type="text" class="form-control" id="email" name="email" value="<?php echo e(old('email')); ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <label class="form-check mb-3">
                        <input type="checkbox" class="form-check-input" name="remember" value="1">
                        <span class="form-check-label">Keep me signed in</span>
                    </label>
                    <button class="btn btn-primary w-100 justify-content-center">Sign in</button>
                    <div class="text-center mt-3"><a href="<?php echo e(route('password.request')); ?>" class="small text-secondary">Forgot password?</a></div>
                </form>
            <?php echo $__env->yieldSection(); ?>
        </div>
    </div>
</div>
</body>
</html>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views\admin\auth\login.blade.php ENDPATH**/ ?>