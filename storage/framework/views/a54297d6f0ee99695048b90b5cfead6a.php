<!doctype html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#ffffff">
    <title><?php echo $__env->yieldContent('title', __('My Learning')); ?> | <?php echo e(setting('site_name', 'Smart Vision Academy')); ?></title>
    <?php if(icon_url()): ?>
        <link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>">
        <link rel="apple-touch-icon" href="<?php echo e(icon_url()); ?>">
    <?php else: ?>
        <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Anek+Bangla:wght@400;500;600;700&family=Baloo+Da+2:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/site.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/student.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/student.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/lms.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/lms.css'))); ?>">
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="stu-body <?php echo e(is_bn() ? 'lang-bn' : 'lang-en'); ?>">
<?php
    $me = auth()->user();
    $unread = $me->unreadNotifications()->count();
    $nav = [
        ['student.dashboard', ['student.dashboard'], 'home', __('Dashboard')],
        ['student.courses', ['student.courses*', 'student.lessons.*', 'student.enrollments.*'], 'graduation', __('My courses')],
        ['student.exams', ['student.exams'], 'trophy', __('Exams and results')],
        ['student.orders', ['student.orders'], 'cart', __('Book orders')],
        ['student.notifications', ['student.notifications'], 'bell', __('Notifications')],
        ['student.profile', ['student.profile'], 'user', __('Profile and password')],
    ];
?>
<div class="stu">
    <aside class="stu-side" aria-label="My account">
        <div class="stu-brand">
            <a href="<?php echo e(route('home')); ?>">
                <?php if(logo_url()): ?><img src="<?php echo e(logo_url()); ?>" alt="<?php echo e(setting('site_name')); ?>" class="brand-logo-full"><?php else: ?><span class="brand-mark" aria-hidden="true"><span></span></span><span class="txt"><strong><?php echo e(setting('site_short_name', 'Smart Vision')); ?></strong><small><?php echo e(__('My Learning')); ?></small></span><?php endif; ?>
            </a>
            <button type="button" class="stu-icon-btn stu-close" data-side-close aria-label="<?php echo e(__('Close menu')); ?>"><?php echo icon('x'); ?></button>
        </div>
        <div class="stu-me">
            <span class="av"><?php if($me->avatar): ?><img src="<?php echo e(media($me->avatar)); ?>" alt=""><?php else: ?><?php echo e(initials($me->name)); ?><?php endif; ?></span>
            <div><strong><?php echo e($me->name); ?></strong><small><?php echo e($me->phone ?: $me->email); ?></small></div>
        </div>
        <nav class="stu-nav">
            <div class="stu-sec"><?php echo e(__('Learning')); ?></div>
            <?php $__currentLoopData = $nav; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$route, $match, $ic, $label]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <a href="<?php echo e(route($route)); ?>" class="stu-link <?php echo e(request()->routeIs(...$match) ? 'active' : ''); ?>"><?php echo icon($ic); ?><span><?php echo e($label); ?></span><?php if($route === 'student.notifications' && $unread): ?><b class="stu-badge"><?php echo e($unread); ?></b><?php endif; ?></a>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <div class="stu-sec"><?php echo e(__('Explore')); ?></div>
            <?php if(Route::has('practice.index')): ?><a href="<?php echo e(route('practice.index')); ?>" class="stu-link <?php echo e(request()->routeIs('practice.*') ? 'active' : ''); ?>"><?php echo icon('clipboard-check'); ?><span><?php echo e(__('MCQ practice')); ?></span><b class="stu-free"><?php echo e(__('Free')); ?></b></a><?php endif; ?>
            <a href="<?php echo e(route('courses.index')); ?>" class="stu-link"><?php echo icon('search'); ?><span><?php echo e(__('All courses')); ?></span></a>
            <a href="<?php echo e(route('exams.index')); ?>" class="stu-link"><?php echo icon('timer'); ?><span><?php echo e(__('Free model tests')); ?></span></a>
            <a href="<?php echo e(route('books.index')); ?>" class="stu-link"><?php echo icon('book'); ?><span><?php echo e(__('Shop')); ?></span></a>
            <a href="<?php echo e(route('resources.index')); ?>" class="stu-link"><?php echo icon('file-text'); ?><span><?php echo e(__('Free resources')); ?></span></a>
        </nav>
        <form method="POST" action="<?php echo e(route('logout')); ?>" class="stu-logout"><?php echo csrf_field(); ?><button><?php echo icon('log-out'); ?> <?php echo e(__('Log out')); ?></button></form>
    </aside>
    <div class="stu-backdrop" data-side-close></div>

    <div class="stu-main">
        <header class="stu-top">
            <button type="button" class="stu-icon-btn stu-burger" data-side-open aria-label="<?php echo e(__('Open menu')); ?>"><?php echo icon('menu'); ?></button>
            <form action="<?php echo e(route('courses.index')); ?>" class="stu-search" role="search">
                <?php echo icon('search'); ?>

                <input type="search" name="q" placeholder="<?php echo e(__('Search courses')); ?>" aria-label="<?php echo e(__('Search courses')); ?>">
            </form>
            <div class="stu-top-right">
                <a href="<?php echo e(route('locale', is_bn() ? 'en' : 'bn')); ?>" class="stu-lang" title="<?php echo e(is_bn() ? 'English' : 'বাংলা'); ?>"><?php echo e(is_bn() ? 'EN' : 'বাং'); ?></a>
                <a href="<?php echo e(route('home')); ?>" class="stu-icon-btn stu-hide-sm" title="<?php echo e(__('Website')); ?>"><?php echo icon('globe'); ?></a>
                <a href="<?php echo e(route('cart')); ?>" class="stu-icon-btn" title="<?php echo e(__('Cart')); ?>" aria-label="<?php echo e(__('Cart')); ?>"><?php echo icon('cart'); ?><?php if(cart_count()): ?><b class="dot"><?php echo e(cart_count()); ?></b><?php endif; ?></a>
                <a href="<?php echo e(route('student.notifications')); ?>" class="stu-icon-btn" title="<?php echo e(__('Notifications')); ?>" aria-label="<?php echo e(__('Notifications')); ?>"><?php echo icon('bell'); ?><?php if($unread): ?><b class="dot"><?php echo e($unread); ?></b><?php endif; ?></a>
                <a href="<?php echo e(route('student.profile')); ?>" class="stu-avatar" title="<?php echo e(__('Profile')); ?>"><?php if($me->avatar): ?><img src="<?php echo e(media($me->avatar)); ?>" alt=""><?php else: ?><?php echo e(initials($me->name)); ?><?php endif; ?></a>
            </div>
        </header>

        <main class="stu-content">
            <?php if(session('success') || session('error') || session('status')): ?>
                <div class="flash <?php echo e(session('error') ? 'flash-error' : 'flash-ok'); ?>" role="status">
                    <?php echo icon(session('error') ? 'alert' : 'check-circle'); ?>

                    <span><?php echo e(session('success') ?? session('error') ?? session('status')); ?></span>
                </div>
            <?php endif; ?>
            <?php echo $__env->yieldContent('dash'); ?>
        </main>

        <footer class="stu-foot">
            <span>&copy; <?php echo e(now()->year); ?> <?php echo e(setting('site_name')); ?></span>
            <span><?php echo e(__('Developed by')); ?> <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </footer>
    </div>
</div>

<nav class="stu-tabbar" aria-label="<?php echo e(__('Quick menu')); ?>">
    <a href="<?php echo e(route('student.dashboard')); ?>" class="<?php echo e(request()->routeIs('student.dashboard') ? 'active' : ''); ?>"><?php echo icon('home'); ?><span><?php echo e(__('Home')); ?></span></a>
    <a href="<?php echo e(route('student.courses')); ?>" class="<?php echo e(request()->routeIs('student.courses*', 'student.lessons.*') ? 'active' : ''); ?>"><?php echo icon('graduation'); ?><span><?php echo e(__('Courses')); ?></span></a>
    <a href="<?php echo e(route('student.exams')); ?>" class="<?php echo e(request()->routeIs('student.exams') ? 'active' : ''); ?>"><?php echo icon('trophy'); ?><span><?php echo e(__('Results')); ?></span></a>
    <a href="<?php echo e(route('student.orders')); ?>" class="<?php echo e(request()->routeIs('student.orders') ? 'active' : ''); ?>"><?php echo icon('cart'); ?><span><?php echo e(__('Orders')); ?></span></a>
    <button type="button" data-side-open><?php echo icon('menu'); ?><span><?php echo e(__('More')); ?></span></button>
</nav>

<div class="toast" data-toast role="status" aria-live="polite"></div>
<script src="<?php echo e(asset('assets/site/site.js')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.js'))); ?>"></script>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
    document.querySelectorAll('[data-side-open]').forEach(b => b.addEventListener('click', () => document.body.classList.add('side-open')));
    document.querySelectorAll('[data-side-close]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('side-open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('side-open'); });
</script>
<script src="<?php echo e(asset('assets/site/app.js')); ?>?v=<?php echo e(filemtime(public_path('assets/site/app.js'))); ?>" defer></script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/layouts/student.blade.php ENDPATH**/ ?>