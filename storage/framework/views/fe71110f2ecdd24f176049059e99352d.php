<!doctype html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <?php
        $siteName = setting('site_name', 'Smart Vision Academy');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : (setting('seo_title') ?: $siteName.' | '.setting('site_tagline', 'Nursing coaching, exams and publications'));
        $metaDesc = trim($__env->yieldContent('description')) ?: setting('seo_description', 'Nursing admission, BNMC licensing and recruitment coaching, online model tests and nursing books from Smart Vision Academy.');
        $ogImage = trim($__env->yieldContent('og_image')) ?: (media(setting('og_image')) ?: logo_url());
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    ?>
    <title><?php echo e($fullTitle); ?></title>
    <meta name="description" content="<?php echo e(\Illuminate\Support\Str::limit(strip_tags($metaDesc), 300)); ?>">
    <?php if(setting('seo_keywords')): ?><meta name="keywords" content="<?php echo e(setting('seo_keywords')); ?>"><?php endif; ?>
    <link rel="canonical" href="<?php echo e($canonical); ?>">
    <meta property="og:type" content="<?php echo $__env->yieldContent('og_type', 'website'); ?>">
    <meta property="og:title" content="<?php echo e($fullTitle); ?>">
    <meta property="og:description" content="<?php echo e(\Illuminate\Support\Str::limit(strip_tags($metaDesc), 300)); ?>">
    <meta property="og:url" content="<?php echo e($canonical); ?>">
    <meta property="og:site_name" content="<?php echo e($siteName); ?>">
    <?php if($ogImage): ?><meta property="og:image" content="<?php echo e($ogImage); ?>"><?php endif; ?>
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#ffffff">
    <?php if(setting('gsc_verification')): ?><meta name="google-site-verification" content="<?php echo e(setting('gsc_verification')); ?>"><?php endif; ?>
    <?php if(icon_url()): ?>
        <link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>">
        <link rel="apple-touch-icon" href="<?php echo e(icon_url()); ?>">
    <?php else: ?>
        <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>">
    <?php endif; ?>
    <link rel="manifest" href="<?php echo e(route('manifest')); ?>">
    <?php echo $__env->yieldPushContent('robots'); ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Anek+Bangla:wght@400;500;600;700&family=Baloo+Da+2:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/site.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/home.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/home.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/navbar.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/navbar.css'))); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/site/theme.css')); ?>?v=<?php echo e(filemtime(public_path('assets/site/theme.css'))); ?>">
    <?php echo $__env->yieldPushContent('head'); ?>
    <?php if($ga = setting('ga_id')): ?>
        <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo e($ga); ?>"></script>
        <script nonce="<?php echo e($cspNonce ?? ''); ?>">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?php echo e($ga); ?>');</script>
    <?php endif; ?>
    <?php if($px = setting('fb_pixel_id')): ?>
        <script nonce="<?php echo e($cspNonce ?? ''); ?>">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?php echo e(preg_replace('/\D/', '', $px)); ?>');fbq('track','PageView');</script>
    <?php endif; ?>
    <script type="application/ld+json" nonce="<?php echo e($cspNonce ?? ''); ?>"><?php echo json_encode(['<?php $__contextArgs = [];
if (context()->has($__contextArgs[0])) :
if (isset($value)) { $__contextPrevious[] = $value; }
$value = context()->get($__contextArgs[0]); ?>' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => $siteName, 'url' => url('/'), 'logo' => logo_url(), 'email' => setting('email'), 'telephone' => setting('phone'), 'address' => setting('address')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
</head>
<body class="<?php echo $__env->yieldContent('body_class'); ?> lang-<?php echo e(app()->getLocale()); ?>">
<a href="#main" class="skip-link"><?php echo e(__('Skip to content')); ?></a>

<?php
    $me = auth()->user();
    $meFirst = $me ? (\Illuminate\Support\Str::before($me->name, ' ') ?: $me->name) : null;
    $meUnread = $me ? $me->unreadNotifications()->count() : 0;
    $latestNotice = \App\Models\Notice::current()->max('created_at');
    $noticeSeen = $me?->notices_seen_at ?? request()->cookie('notices_seen');
    $noticeDot = $latestNotice && (! $noticeSeen || \Illuminate\Support\Carbon::parse($latestNotice)->gt(\Illuminate\Support\Carbon::parse($noticeSeen)));
    $otherLocale = is_bn() ? 'en' : 'bn';
?>

<header class="site-header tn" data-header>
    <div class="container tn-inner">
        <a href="<?php echo e(route('home')); ?>" class="brand" aria-label="<?php echo e($siteName); ?>">
            <?php if(logo_url()): ?>
                <img src="<?php echo e(logo_url()); ?>" alt="<?php echo e($siteName); ?>" class="brand-logo-full" width="924" height="264">
            <?php else: ?>
                <span class="brand-mark" aria-hidden="true"><span></span></span>
                <span class="brand-text"><strong><?php echo e(setting('site_short_name', 'Smart Vision')); ?></strong><small>Academy</small></span>
            <?php endif; ?>
        </a>

        <div class="tn-search" x-data="navSearch" @click.outside="close" @keydown.escape="close">
            <form action="<?php echo e(route('search')); ?>" method="GET" role="search" class="tn-search-box" @keydown="onKey">
                <?php echo icon('search'); ?>

                <input type="search" name="q" x-ref="input" @input="onInput" @focus="openPanel" placeholder="<?php echo e(__('Search courses...')); ?>" autocomplete="off" aria-label="<?php echo e(__('Search courses...')); ?>">
            </form>
            <div class="tn-results" x-show="showPanel" x-cloak @keydown="onKey">
                <div class="nb-loading" x-show="loading"><?php echo e(__('Searching...')); ?></div>
                <template x-for="g in groups" :key="g.label">
                    <div class="nb-group">
                        <div class="nb-group-title" x-text="g.label"></div>
                        <template x-for="it in g.items" :key="it.url">
                            <a :href="it.url" class="nb-sug" data-sug><span class="ph"><img :src="it.img" alt="" x-show="it.img"></span><span class="tx"><strong x-text="it.title"></strong><small x-text="it.meta"></small></span></a>
                        </template>
                    </div>
                </template>
                <div class="nb-empty" x-show="showEmpty"><?php echo e(__('No match. Try another word.')); ?></div>
                <a :href="allUrl" class="nb-all" x-show="hasResults" data-sug><?php echo e(__('See all results')); ?> <?php echo icon('arrow-right'); ?></a>
            </div>
        </div>

        <nav class="tn-nav" aria-label="<?php echo e(__('Main menu')); ?>">
            <?php if(auth()->guard()->check()): ?>
                <?php if (! ($me->isStaff())): ?>
                    <div class="nav-item has-drop">
                        <a href="<?php echo e(route('student.dashboard')); ?>" class="nav-link <?php echo e(request()->routeIs('student.*') ? 'active' : ''); ?>"><?php echo e(__('Dashboard')); ?> <?php echo icon('chevron-down', 'icon caret'); ?></a>
                        <div class="drop">
                            <a href="<?php echo e(route('student.dashboard')); ?>"><?php echo icon('home'); ?> <?php echo e(__('My dashboard')); ?></a>
                            <a href="<?php echo e(route('student.courses')); ?>"><?php echo icon('graduation'); ?> <?php echo e(__('My courses')); ?></a>
                            <a href="<?php echo e(route('student.exams')); ?>"><?php echo icon('trophy'); ?> <?php echo e(__('Exams and results')); ?></a>
                            <a href="<?php echo e(route('student.orders')); ?>"><?php echo icon('cart'); ?> <?php echo e(__('My orders')); ?></a>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
            <a href="<?php echo e(route('courses.index')); ?>" class="nav-link <?php echo e(request()->routeIs('courses.*') ? 'active' : ''); ?>"><?php echo e(__('All courses')); ?></a>
            <a href="<?php echo e(route('books.index')); ?>" class="nav-link <?php echo e(request()->routeIs('books.*', 'cart', 'checkout') ? 'active' : ''); ?>"><?php echo e(__('Shop')); ?></a>
            <?php if(auth()->guard()->check()): ?>
                <a href="<?php echo e(route('practice.index')); ?>" class="nav-link <?php echo e(request()->routeIs('practice.*') ? 'active' : ''); ?>"><?php echo e(__('MCQ Practice')); ?> <b class="tn-free"><?php echo e(__('Free')); ?></b></a>
            <?php else: ?>
                <a href="<?php echo e(route('notices.index')); ?>" class="nav-link <?php echo e(request()->routeIs('notices.*') ? 'active' : ''); ?>"><?php echo e(__('Notice')); ?><?php if($noticeDot): ?><i class="tn-dot" aria-label="<?php echo e(__('New notice')); ?>"></i><?php endif; ?></a>
                <a href="<?php echo e(route('contact')); ?>" class="nav-link <?php echo e(request()->routeIs('contact') ? 'active' : ''); ?>"><?php echo e(__('Contact')); ?></a>
            <?php endif; ?>
            <div class="nav-item has-drop">
                <button type="button" class="nav-link"><?php echo e(__('More')); ?> <?php echo icon('chevron-down', 'icon caret'); ?></button>
                <div class="drop">
                    <?php if(auth()->guard()->check()): ?>
                        <a href="<?php echo e(route('notices.index')); ?>"><?php echo icon('bell'); ?> <?php echo e(__('Notice')); ?><?php if($noticeDot): ?><i class="tn-dot"></i><?php endif; ?></a>
                        <a href="<?php echo e(route('contact')); ?>"><?php echo icon('phone'); ?> <?php echo e(__('Contact')); ?></a>
                    <?php else: ?>
                        <a href="<?php echo e(route('practice.index')); ?>"><?php echo icon('timer'); ?> <?php echo e(__('MCQ Practice')); ?></a>
                    <?php endif; ?>
                    <a href="<?php echo e(route('exams.lookup')); ?>"><?php echo icon('trophy'); ?> <?php echo e(__('Find a result')); ?></a>
                    <a href="<?php echo e(route('courses.fees')); ?>"><?php echo icon('tag'); ?> <?php echo e(__('Course fees')); ?></a>
                    <a href="<?php echo e(route('resources.index')); ?>"><?php echo icon('file-text'); ?> <?php echo e(__('Free resources')); ?></a>
                    <a href="<?php echo e(route('orders.track')); ?>"><?php echo icon('truck'); ?> <?php echo e(__('Track an order')); ?></a>
                    <a href="<?php echo e(route('career')); ?>"><?php echo icon('briefcase'); ?> <?php echo e(__('Career and higher education')); ?></a>
                    <a href="<?php echo e(route('trainings.index')); ?>"><?php echo icon('award'); ?> <?php echo e(__('Professional training')); ?></a>
                    <a href="<?php echo e(route('about')); ?>"><?php echo icon('building'); ?> <?php echo e(__('About us')); ?></a>
                </div>
            </div>
        </nav>

        <div class="tn-actions">
            <a href="<?php echo e(route('locale', $otherLocale)); ?>" class="tn-lang" title="<?php echo e($otherLocale === 'en' ? 'Switch to English' : 'বাংলায় দেখুন'); ?>"><?php echo e($otherLocale === 'en' ? 'EN' : 'বাং'); ?></a>

            <div class="nb-pop-wrap" x-data="miniCart" data-cart-initial="<?php echo e(cart_count()); ?>" @keydown.escape.window="close" @click.outside="close">
                <button type="button" class="icon-btn cart-btn" @click="toggle" :aria-expanded="expanded" aria-label="<?php echo e(__('Cart')); ?>"><?php echo icon('cart'); ?><span class="cart-count" data-cart-count x-text="count" x-show="hasCount" <?php if(! cart_count()): ?> hidden <?php endif; ?>><?php echo e(cart_count()); ?></span></button>
                <div class="nb-pop nb-cart" x-show="open" x-transition.origin.top.right x-cloak>
                    <div class="nb-pop-head"><strong><?php echo e(__('Your cart')); ?></strong><a href="<?php echo e(route('cart')); ?>"><?php echo e(__('Open cart')); ?></a></div>
                    <div class="nb-loading" x-show="loading"><?php echo e(__('Loading...')); ?></div>
                    <div class="nb-empty" x-show="isEmpty"><?php echo icon('cart'); ?><span><?php echo e(__('Your cart is empty.')); ?></span><a href="<?php echo e(route('books.index')); ?>" class="btn btn-sm btn-accent"><?php echo e(__('Visit the shop')); ?></a></div>
                    <template x-for="it in items" :key="it.id">
                        <div class="nb-cart-row">
                            <a :href="it.url" class="ph"><img :src="it.img" alt="" x-show="it.img"></a>
                            <div class="tx"><a :href="it.url" x-text="it.title"></a><small><span x-text="it.qty"></span> × <span x-text="it.price"></span></small></div>
                            <button type="button" class="rm" :data-id="it.id" @click="remove" aria-label="<?php echo e(__('Remove')); ?>"><?php echo icon('x'); ?></button>
                        </div>
                    </template>
                    <div class="nb-cart-foot" x-show="hasCount">
                        <div><span><?php echo e(__('Subtotal')); ?></span><strong x-text="subtotal"></strong></div>
                        <a href="<?php echo e(route('checkout')); ?>" class="btn btn-accent btn-block"><?php echo e(__('Checkout')); ?> <?php echo icon('arrow-right'); ?></a>
                    </div>
                </div>
            </div>

            <?php if(auth()->guard()->check()): ?>
                <div class="nb-pop-wrap" x-data="notifBell" data-unread="<?php echo e($meUnread); ?>" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="icon-btn" @click="toggle" :aria-expanded="expanded" aria-label="<?php echo e(__('Notifications')); ?>"><?php echo icon('bell'); ?><span class="cart-count" x-show="hasUnread" x-text="unread" <?php if(! $meUnread): ?> hidden <?php endif; ?>><?php echo e(num($meUnread)); ?></span></button>
                    <div class="nb-pop nb-notif" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="nb-pop-head"><strong><?php echo e(__('Notifications')); ?></strong><a href="<?php echo e(route('student.notifications')); ?>"><?php echo e(__('View all')); ?></a></div>
                        <div class="nb-empty" x-show="isEmpty"><?php echo icon('bell'); ?><span><?php echo e(__('No notifications yet.')); ?></span></div>
                        <template x-for="n in items">
                            <a :href="n.url" class="nb-notif-row"><strong x-text="n.title"></strong><span x-text="n.message"></span><small x-text="n.at"></small></a>
                        </template>
                    </div>
                </div>

                <div class="nb-pop-wrap" x-data="dropdown" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="nb-me" @click="toggle" :aria-expanded="expanded" aria-label="<?php echo e(__('My account')); ?>">
                        <span class="av"><?php if($me->avatar): ?><img src="<?php echo e(media($me->avatar)); ?>" alt=""><?php else: ?><?php echo e(initials($me->name)); ?><?php endif; ?></span>
                    </button>
                    <div class="nb-pop nb-user" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="nb-user-head">
                            <span class="av"><?php if($me->avatar): ?><img src="<?php echo e(media($me->avatar)); ?>" alt=""><?php else: ?><?php echo e(initials($me->name)); ?><?php endif; ?></span>
                            <div><strong><?php echo e($me->name); ?></strong><small><?php echo e($me->phone ?: $me->email); ?></small></div>
                        </div>
                        <?php if($me->isStaff()): ?>
                            <a href="<?php echo e(route('admin.dashboard')); ?>" class="nb-item"><?php echo icon('grid'); ?> <?php echo e(__('Admin panel')); ?></a>
                            <a href="<?php echo e(route('admin.profile')); ?>" class="nb-item"><?php echo icon('user'); ?> <?php echo e(__('Profile and security')); ?></a>
                        <?php else: ?>
                            <a href="<?php echo e(route('student.dashboard')); ?>" class="nb-item"><?php echo icon('home'); ?> <?php echo e(__('My dashboard')); ?></a>
                            <a href="<?php echo e(route('student.courses')); ?>" class="nb-item"><?php echo icon('graduation'); ?> <?php echo e(__('My courses')); ?></a>
                            <a href="<?php echo e(route('student.exams')); ?>" class="nb-item"><?php echo icon('trophy'); ?> <?php echo e(__('Exams and results')); ?></a>
                            <a href="<?php echo e(route('student.orders')); ?>" class="nb-item"><?php echo icon('cart'); ?> <?php echo e(__('My orders')); ?></a>
                            <a href="<?php echo e(route('student.notifications')); ?>" class="nb-item"><?php echo icon('bell'); ?> <?php echo e(__('Notifications')); ?> <?php if($meUnread): ?><b><?php echo e(num($meUnread)); ?></b><?php endif; ?></a>
                            <a href="<?php echo e(route('student.profile')); ?>" class="nb-item"><?php echo icon('user'); ?> <?php echo e(__('Profile')); ?></a>
                        <?php endif; ?>
                        <form method="POST" action="<?php echo e(route('logout')); ?>" class="nb-out"><?php echo csrf_field(); ?><button class="nb-item"><?php echo icon('log-out'); ?> <?php echo e(__('Log out')); ?></button></form>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="tn-login"><?php echo e(__('Log in')); ?></a>
            <?php endif; ?>
            <button type="button" class="icon-btn menu-btn" data-drawer-open aria-label="<?php echo e(__('Open menu')); ?>"><?php echo icon('menu'); ?></button>
        </div>
    </div>
</header>

<div class="drawer" data-drawer aria-hidden="true">
    <div class="drawer-backdrop" data-drawer-close></div>
    <aside class="drawer-panel" role="dialog" aria-label="<?php echo e(__('Menu')); ?>">
        <div class="drawer-head">
            <?php if(logo_url()): ?><img src="<?php echo e(logo_url()); ?>" alt="<?php echo e($siteName); ?>" class="brand-logo-full" width="924" height="264" loading="lazy"><?php else: ?><span class="brand-text"><strong><?php echo e(setting('site_short_name', 'Smart Vision')); ?></strong><small>Academy</small></span><?php endif; ?>
            <button type="button" class="icon-btn" data-drawer-close aria-label="<?php echo e(__('Close menu')); ?>"><?php echo icon('x'); ?></button>
        </div>
        <form action="<?php echo e(route('search')); ?>" method="GET" class="drawer-search"><?php echo icon('search'); ?><input type="search" name="q" placeholder="<?php echo e(__('Search courses...')); ?>" aria-label="<?php echo e(__('Search courses...')); ?>"></form>
        <nav class="drawer-nav">
            <?php if(auth()->guard()->check()): ?>
                <?php if (! ($me->isStaff())): ?><a href="<?php echo e(route('student.dashboard')); ?>"><?php echo icon('home'); ?> <?php echo e(__('Dashboard')); ?></a><?php endif; ?>
            <?php endif; ?>
            <details>
                <summary><?php echo icon('graduation'); ?> <?php echo e(__('All courses')); ?> <?php echo icon('chevron-down', 'icon caret'); ?></summary>
                <a href="<?php echo e(route('courses.index')); ?>" class="sub"><?php echo e(__('All courses')); ?></a>
                <?php $__currentLoopData = $navCategories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $group): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <a href="<?php echo e(route('courses.index', ['category' => $group->slug])); ?>" class="sub"><?php echo e($group->label()); ?></a>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </details>
            <a href="<?php echo e(route('books.index')); ?>"><?php echo icon('book'); ?> <?php echo e(__('Shop')); ?></a>
            <a href="<?php echo e(route('practice.index')); ?>"><?php echo icon('timer'); ?> <?php echo e(__('MCQ Practice')); ?> <b class="tn-free"><?php echo e(__('Free')); ?></b></a>
            <a href="<?php echo e(route('notices.index')); ?>"><?php echo icon('bell'); ?> <?php echo e(__('Notice')); ?><?php if($noticeDot): ?><i class="tn-dot"></i><?php endif; ?></a>
            <a href="<?php echo e(route('exams.lookup')); ?>"><?php echo icon('trophy'); ?> <?php echo e(__('Find a result')); ?></a>
            <a href="<?php echo e(route('courses.fees')); ?>"><?php echo icon('tag'); ?> <?php echo e(__('Course fees')); ?></a>
            <a href="<?php echo e(route('resources.index')); ?>"><?php echo icon('file-text'); ?> <?php echo e(__('Free resources')); ?></a>
            <a href="<?php echo e(route('career')); ?>"><?php echo icon('briefcase'); ?> <?php echo e(__('Career and higher education')); ?></a>
            <a href="<?php echo e(route('about')); ?>"><?php echo icon('building'); ?> <?php echo e(__('About us')); ?></a>
            <a href="<?php echo e(route('contact')); ?>"><?php echo icon('phone'); ?> <?php echo e(__('Contact')); ?></a>
            <a href="<?php echo e(route('locale', $otherLocale)); ?>"><?php echo icon('globe'); ?> <?php echo e($otherLocale === 'en' ? 'English' : 'বাংলা'); ?></a>
        </nav>
        <div class="drawer-foot">
            <?php if(auth()->guard()->check()): ?>
                <a href="<?php echo e($me->isStaff() ? route('admin.dashboard') : route('student.dashboard')); ?>" class="btn btn-primary btn-block"><?php echo icon('graduation'); ?> <?php echo e(__('Dashboard')); ?></a>
            <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="btn btn-primary btn-block"><?php echo e(__('Log in')); ?></a>
            <?php endif; ?>
        </div>
    </aside>
</div>

<main id="main">
    <?php if(session('success') || session('error') || session('status')): ?>
        <div class="container">
            <div class="flash <?php echo e(session('error') ? 'flash-error' : 'flash-ok'); ?>" role="status">
                <?php echo icon(session('error') ? 'alert' : 'check-circle'); ?>

                <span><?php echo e(session('success') ?? session('error') ?? session('status')); ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php echo $__env->yieldContent('content'); ?>
</main>

<footer class="site-footer tf">
    <div class="container">
        <div class="tf-grid">
            <div class="tf-about">
                <a href="<?php echo e(route('home')); ?>" class="brand">
                    <?php if(logo_url()): ?><img src="<?php echo e(logo_url()); ?>" alt="<?php echo e($siteName); ?>" class="brand-logo-full" width="924" height="264" loading="lazy"><?php else: ?><span class="brand-text"><strong><?php echo e(setting('site_short_name', 'Smart Vision')); ?></strong><small>Academy</small></span><?php endif; ?>
                </a>
                <p><?php echo e(__('Nursing admission and health job preparation, everything in one platform.')); ?></p>
                
                <?php if(setting('app_android_url') || setting('app_ios_url')): ?>
                    <div class="tf-apps">
                        <?php if(setting('app_android_url')): ?><a href="<?php echo e(setting('app_android_url')); ?>" target="_blank" rel="noopener" class="tf-app"><?php echo icon('smartphone'); ?><span><small><?php echo e(__('Get it on')); ?></small><b>Google Play</b></span></a><?php endif; ?>
                        <?php if(setting('app_ios_url')): ?><a href="<?php echo e(setting('app_ios_url')); ?>" target="_blank" rel="noopener" class="tf-app"><?php echo icon('smartphone'); ?><span><small><?php echo e(__('Download on the')); ?></small><b>App Store</b></span></a><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div>
                <h3><?php echo e(__('Company')); ?></h3>
                <a href="<?php echo e(route('about')); ?>"><?php echo e(__('About us')); ?></a>
                <a href="<?php echo e(route('notices.index')); ?>"><?php echo e(__('Notice')); ?></a>
                <a href="<?php echo e(route('career')); ?>"><?php echo e(__('Career and higher education')); ?></a>
                <a href="<?php echo e(route('research')); ?>"><?php echo e(__('Research and consultancy')); ?></a>
                <a href="<?php echo e(route('contact')); ?>"><?php echo e(__('Contact')); ?></a>
            </div>
            <div>
                <h3><?php echo e(__('Others')); ?></h3>
                <a href="<?php echo e(route('courses.index')); ?>"><?php echo e(__('All courses')); ?></a>
                <a href="<?php echo e(route('practice.index')); ?>"><?php echo e(__('MCQ Practice')); ?></a>
                <a href="<?php echo e(route('books.index')); ?>"><?php echo e(__('Shop')); ?></a>
                <a href="<?php echo e(route('resources.index')); ?>"><?php echo e(__('Free resources')); ?></a>
                <a href="<?php echo e(route('orders.track')); ?>"><?php echo e(__('Track an order')); ?></a>
                <?php $__currentLoopData = $footerPages; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><a href="<?php echo e(route('page', $p->slug)); ?>"><?php echo e(__($p->title)); ?></a><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </div>
            <div class="tf-contact">
                <h3><?php echo e(__('Contact us')); ?></h3>
                <?php if(setting('phone')): ?><p><?php echo icon('phone'); ?> <a href="tel:<?php echo e(preg_replace('/[^\d+]/', '', setting('phone'))); ?>"><?php echo e(setting('phone')); ?></a></p><?php endif; ?>
                <?php if(setting('email')): ?><p><?php echo icon('mail'); ?> <a href="mailto:<?php echo e(setting('email')); ?>"><?php echo e(setting('email')); ?></a></p><?php endif; ?>
                <?php if(setting('address')): ?><p><?php echo icon('map-pin'); ?> <span><?php echo e(setting('address')); ?></span></p><?php endif; ?>
                <div class="socials">
                    <?php $__currentLoopData = ['facebook' => 'facebook', 'youtube' => 'youtube', 'linkedin' => 'linkedin']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $ic): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if(setting($key)): ?><a href="<?php echo e(setting($key)); ?>" target="_blank" rel="noopener" aria-label="<?php echo e(ucfirst($key)); ?>"><?php echo icon($ic); ?></a><?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <?php if(setting('whatsapp')): ?><a href="https://wa.me/<?php echo e(preg_replace('/\D/', '', setting('whatsapp'))); ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo icon('whatsapp'); ?></a><?php endif; ?>
                </div>
            </div>
        </div>
        <div class="footer-pay">
            <span class="lbl"><?php echo e(__('Pay with')); ?></span>
            <div class="pay-logos">
                <?php $__currentLoopData = $footerPayments; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $pm): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <span class="pm" title="<?php echo e($pm->name); ?>"><?php if($pm->logo): ?><img src="<?php echo e(media($pm->logo)); ?>" alt="<?php echo e($pm->name); ?>" width="72" height="36" loading="lazy"><?php else: ?><?php echo e($pm->name); ?><?php endif; ?></span>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php if(setting('cod_enabled')): ?><span class="pm" title="<?php echo e(__('Cash on delivery')); ?>"><img src="<?php echo e(asset('uploads/seed/payments/cod.svg')); ?>" alt="<?php echo e(__('Cash on delivery')); ?>" width="72" height="36" loading="lazy"></span><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?php echo e(num(now()->year)); ?> <?php echo e($siteName); ?>. <?php echo e(__('All rights reserved.')); ?></span>
            <span>Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </div>
    </div>
</footer>

<div class="tn-float">
    <?php if(setting('phone')): ?><a href="tel:<?php echo e(preg_replace('/[^\d+]/', '', setting('phone'))); ?>" class="tn-float-call" aria-label="<?php echo e(__('Call us')); ?>"><?php echo icon('phone'); ?></a><?php endif; ?>
    <?php if(setting('whatsapp')): ?><a href="https://wa.me/<?php echo e(preg_replace('/\D/', '', setting('whatsapp'))); ?>" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp"><?php echo icon('whatsapp'); ?></a><?php endif; ?>
</div>

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="<?php echo e(asset('assets/site/site.js')); ?>?v=<?php echo e(filemtime(public_path('assets/site/site.js'))); ?>"></script>
<script src="<?php echo e(asset('assets/site/app.js')); ?>?v=<?php echo e(filemtime(public_path('assets/site/app.js'))); ?>" defer></script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/layouts/site.blade.php ENDPATH**/ ?>