<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0A0118">
    <title>@yield('title', __('My Learning')) | {{ setting('site_name', 'Smart Vision Academy') }}</title>
    @if (icon_url())
        <link rel="icon" type="image/png" href="{{ icon_url() }}">
        <link rel="apple-touch-icon" href="{{ icon_url() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/student.css') }}?v={{ filemtime(public_path('assets/site/student.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/lms.css') }}?v={{ filemtime(public_path('assets/site/lms.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/core.css') }}?v={{ filemtime(public_path('assets/site/core.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-student.css') }}?v={{ filemtime(public_path('assets/site/ph-student.css')) }}">
    <script nonce="{{ $cspNonce ?? '' }}">(function(){try{var d=document.documentElement,f=localStorage.getItem('sva-font'),t=localStorage.getItem('sva-theme');if(f)d.setAttribute('data-font',f);if(t==='light')d.setAttribute('data-theme','light');}catch(e){}})();</script>
    @if (config('services.webpush.public_key'))<meta name="vapid-key" content="{{ config('services.webpush.public_key') }}">@endif
    <link rel="manifest" href="{{ route('manifest') }}">
    @stack('head')
    <link rel="stylesheet" href="{{ asset('assets/site/ph-light.css') }}?v={{ filemtime(public_path('assets/site/ph-light.css')) }}">
</head>
<body class="stu-body {{ is_bn() ? 'lang-bn' : 'lang-en' }}" data-signed-in>
@php
    $me = auth()->user();
    $unread = $me->unreadNotifications()->count();
    $nav = [
        ['student.dashboard', ['student.dashboard'], 'home', __('Dashboard')],
        ['student.courses', ['student.courses*', 'student.lessons.*', 'student.enrollments.*'], 'graduation', __('My courses')],
        ['student.classes', ['student.classes'], 'live', __('Classes')],
        ['student.materials', ['student.materials'], 'file-text', __('Materials')],
        ['student.exams', ['student.exams'], 'trophy', __('Exams and results')],
        ['student.orders', ['student.orders'], 'cart', __('Book orders')],
        ['student.trainings', ['student.trainings*'], 'award', __('My trainings')],
        ['student.notifications', ['student.notifications'], 'bell', __('Notifications')],
        ['student.profile', ['student.profile'], 'user', __('Profile and password')],
    ];
    // Feature modules; each link appears only when its module is installed.
    $moreNav = [
        __('My progress') => [
            ['student.achievements', ['student.achievements*'], 'award', __('My achievements')],
            ['student.streak', ['student.streak*'], 'zap', __('Study streak')],
            ['student.notes', ['student.notes*'], 'pen', __('My notes')],
            ['student.exampro.packs', ['student.exampro.*'], 'layers', __('My test packs')],
            ['student.grow.index', ['student.grow.*'], 'gift', __('Rewards and installments')],
        ],
        __('Study tools') => [
            ['student.flashcards', ['student.flashcards*'], 'layers', __('My flashcards')],
            ['student.planner', ['student.planner*'], 'calendar', __('Study planner')],
            ['student.careplans.index', ['student.careplans.*'], 'clipboard', __('My care plans')],
            ['student.diary.index', ['student.diary.*'], 'book-open', __('Rotation diary')],
            ['student.buddy', ['student.buddy*'], 'users', __('Study buddy')],
        ],
    ];
@endphp
<div class="stu">
    <aside class="stu-side" aria-label="{{ __('My account') }}">
        <div class="stu-brand">
            <a href="{{ route('home') }}">
                @if (logo_url())<img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="{{ setting('site_name') }}" class="brand-logo-full tf-logo-dark"><img src="{{ logo_url() }}" alt="" aria-hidden="true" class="brand-logo-full tf-logo-light">@else<span class="brand-mark" aria-hidden="true"><span></span></span><span class="txt"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>{{ __('My Learning') }}</small></span>@endif
            </a>
            <button type="button" class="stu-icon-btn stu-close" data-side-close aria-label="{{ __('Close menu') }}">{!! icon('x') !!}</button>
        </div>
        <div class="stu-me">
            <span class="av">@if ($me->avatar)<img src="{{ media($me->avatar) }}" alt="">@else{{ initials($me->name) }}@endif</span>
            <div><strong>{{ $me->name }}</strong><small>{{ $me->phone ?: $me->email }}</small></div>
        </div>
        <nav class="stu-nav">
            <div class="stu-sec">{{ __('Learning') }}</div>
            @foreach ($nav as [$route, $match, $ic, $label])
                <a href="{{ route($route) }}" class="stu-link {{ request()->routeIs(...$match) ? 'active' : '' }}">{!! icon($ic) !!}<span>{{ $label }}</span>@if ($route === 'student.notifications' && $unread)<b class="stu-badge">{{ $unread }}</b>@endif</a>
            @endforeach
            @foreach ($moreNav as $section => $links)
                @php $links = array_filter($links, fn ($l) => Route::has($l[0])); @endphp
                @if ($links)
                    <div class="stu-sec">{{ $section }}</div>
                    @foreach ($links as [$route, $match, $ic, $label])
                        <a href="{{ route($route) }}" class="stu-link {{ request()->routeIs(...$match) ? 'active' : '' }}">{!! icon($ic) !!}<span>{{ $label }}</span></a>
                    @endforeach
                @endif
            @endforeach
            @if (Route::has('qb.progress'))
                <div class="stu-sec">{{ __('Question Bank') }}</div>
                <a href="{{ route('qb.progress') }}" class="stu-link {{ request()->routeIs('qb.progress') ? 'active' : '' }}">{!! icon('bar-chart') !!}<span>{{ __('My progress') }}</span></a>
                <a href="{{ route('qb.bookmarks') }}" class="stu-link {{ request()->routeIs('qb.bookmarks') ? 'active' : '' }}">{!! icon('star') !!}<span>{{ __('Bookmarks') }}</span></a>
                <a href="{{ route('qb.mistakes') }}" class="stu-link {{ request()->routeIs('qb.mistakes') ? 'active' : '' }}">{!! icon('refresh') !!}<span>{{ __('Wrong questions') }}</span></a>
            @endif
            <div class="stu-sec">{{ __('Explore') }}</div>
            @if (Route::has('practice.index'))<a href="{{ route('practice.index') }}" class="stu-link {{ request()->routeIs('practice.*') ? 'active' : '' }}">{!! icon('clipboard-check') !!}<span>{{ __('MCQ practice') }}</span><b class="stu-free">{{ __('Free') }}</b></a>@endif
            <a href="{{ route('courses.index') }}" class="stu-link">{!! icon('search') !!}<span>{{ __('All courses') }}</span></a>
            <a href="{{ route('exams.index') }}" class="stu-link">{!! icon('timer') !!}<span>{{ __('Free model tests') }}</span></a>
            <a href="{{ route('books.index') }}" class="stu-link">{!! icon('book') !!}<span>{{ __('Shop') }}</span></a>
            <a href="{{ route('resources.index') }}" class="stu-link">{!! icon('file-text') !!}<span>{{ __('Free resources') }}</span></a>
            @if (Route::has('tools.index'))<a href="{{ route('tools.index') }}" class="stu-link">{!! icon('ruler') !!}<span>{{ __('Study Tools') }}</span></a>@endif
            @if (Route::has('community.index'))<a href="{{ route('community.index') }}" class="stu-link">{!! icon('message') !!}<span>{{ __('Community') }}</span></a>@endif
            @if (Route::has('stories.share'))<a href="{{ route('stories.share') }}" class="stu-link">{!! icon('star') !!}<span>{{ __('Share your result') }}</span></a>@endif
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="stu-logout">@csrf<button>{!! icon('log-out') !!} {{ __('Log out') }}</button></form>
    </aside>
    <div class="stu-backdrop" data-side-close></div>

    <div class="stu-main">
        <header class="stu-top">
            <button type="button" class="stu-icon-btn stu-burger" data-side-open aria-label="{{ __('Open menu') }}">{!! icon('menu') !!}</button>
            <form action="{{ route('courses.index') }}" class="stu-search" role="search">
                {!! icon('search') !!}
                <input type="search" name="q" placeholder="{{ __('Search courses') }}" aria-label="{{ __('Search courses') }}">
            </form>
            <div class="stu-top-right">
                <a href="{{ route('locale', is_bn() ? 'en' : 'bn') }}" class="stu-lang" title="{{ is_bn() ? 'English' : 'বাংলা' }}">{{ is_bn() ? 'EN' : 'বাং' }}</a>
                <a href="{{ route('home') }}" class="stu-icon-btn stu-hide-sm" title="{{ __('Website') }}">{!! icon('globe') !!}</a>
                <a href="{{ route('cart') }}" class="stu-icon-btn" title="{{ __('Cart') }}" aria-label="{{ __('Cart') }}">{!! icon('cart') !!}@if (cart_count())<b class="dot">{{ cart_count() }}</b>@endif</a>
                <a href="{{ route('student.notifications') }}" class="stu-icon-btn" title="{{ __('Notifications') }}" aria-label="{{ __('Notifications') }}">{!! icon('bell') !!}@if ($unread)<b class="dot">{{ $unread }}</b>@endif</a>
                <div class="stu-acct" x-data="dropdown" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="stu-acct-btn" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('My account') }}">
                        <span class="stu-avatar">@if ($me->avatar)<img src="{{ media($me->avatar) }}" alt="">@else{{ initials($me->name) }}@endif</span>
                        {!! icon('chevron-down', 'icon nb-me-caret') !!}
                    </button>
                    <div class="stu-acct-pop" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="stu-acct-head"><strong>{{ $me->name }}</strong><small>{{ $me->phone ?: $me->email }}</small></div>
                        <a href="{{ route('student.dashboard') }}">{!! icon('home') !!} {{ __('My dashboard') }}</a>
                        <a href="{{ route('student.courses') }}">{!! icon('graduation') !!} {{ __('My courses') }}</a>
                        <a href="{{ route('student.exams') }}">{!! icon('trophy') !!} {{ __('Exams and results') }}</a>
                        <a href="{{ route('student.orders') }}">{!! icon('cart') !!} {{ __('My orders') }}</a>
                        @if (Route::has('jobs.tracker'))<a href="{{ route('jobs.tracker') }}">{!! icon('briefcase') !!} {{ __('My Applications') }}</a>@endif
                        <a href="{{ route('student.notifications') }}">{!! icon('bell') !!} {{ __('Notifications') }}</a>
                        <a href="{{ route('student.profile') }}">{!! icon('user') !!} {{ __('Profile and password') }}</a>
                        <div class="nb-prefs">@include('site.partials.reading-prefs')</div>
                        <form method="POST" action="{{ route('logout') }}">@csrf<button>{!! icon('log-out') !!} {{ __('Log out') }}</button></form>
                    </div>
                </div>
            </div>
        </header>

        <main class="stu-content">
            @if (session('success') || session('error') || session('status'))
                <div class="flash {{ session('error') ? 'flash-error' : 'flash-ok' }}" role="status">
                    {!! icon(session('error') ? 'alert' : 'check-circle') !!}
                    <span>{{ session('success') ?? session('error') ?? session('status') }}</span>
                </div>
            @endif
            @yield('dash')
        </main>

        <footer class="stu-foot">
            <span>&copy; {{ num(now()->year) }} {{ setting('site_name') }}</span>
            <span>{{ __('Developed by') }} <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </footer>
    </div>
</div>

<nav class="stu-tabbar" aria-label="{{ __('Quick menu') }}">
    <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">{!! icon('home') !!}<span>{{ __('Home') }}</span></a>
    <a href="{{ route('student.courses') }}" class="{{ request()->routeIs('student.courses*', 'student.lessons.*') ? 'active' : '' }}">{!! icon('graduation') !!}<span>{{ __('Courses') }}</span></a>
    <a href="{{ route('student.exams') }}" class="{{ request()->routeIs('student.exams') ? 'active' : '' }}">{!! icon('trophy') !!}<span>{{ __('Results') }}</span></a>
    <a href="{{ route('student.orders') }}" class="{{ request()->routeIs('student.orders') ? 'active' : '' }}">{!! icon('cart') !!}<span>{{ __('Orders') }}</span></a>
    <button type="button" data-side-open>{!! icon('menu') !!}<span>{{ __('More') }}</span></button>
</nav>

<div class="toast" data-toast role="status" aria-live="polite"></div>
<script src="{{ asset('assets/site/site.js') }}?v={{ filemtime(public_path('assets/site/site.js')) }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    document.querySelectorAll('[data-side-open]').forEach(b => b.addEventListener('click', () => document.body.classList.add('side-open')));
    document.querySelectorAll('[data-side-close]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('side-open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('side-open'); });
</script>
<script src="{{ asset('assets/site/pwa.js') }}?v={{ filemtime(public_path('assets/site/pwa.js')) }}" defer></script>
<script src="{{ asset('assets/site/app.js') }}?v={{ filemtime(public_path('assets/site/app.js')) }}" defer></script>
@stack('alpine')
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
@stack('scripts')
</body>
</html>
