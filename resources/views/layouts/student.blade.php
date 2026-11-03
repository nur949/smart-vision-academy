<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="@yield('robots', 'noindex, nofollow')">
    @hasSection('description')<meta name="description" content="@yield('description')">@endif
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
<body class="stu-body {{ is_bn() ? 'lang-bn' : 'lang-en' }}" @auth data-signed-in @endauth x-data="panelShell" :class="bodyClass" @keydown.escape.window="closeSide">
@php
    // The Question Bank uses this shell too, so a visitor who is not signed in must be able to see it.
    $me = auth()->user();
    $unread = $me ? $me->unreadNotifications()->count() : 0;
    $inQb = request()->routeIs('qb.*', 'practice.*');
@endphp
<div class="stu">
    <aside class="stu-side" aria-label="{{ __('My account') }}">
        <div class="stu-brand">
            <a href="{{ route('home') }}">
                @if (logo_url())<img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="{{ setting('site_name') }}" class="brand-logo-full tf-logo-dark"><img src="{{ logo_url() }}" alt="" aria-hidden="true" class="brand-logo-full tf-logo-light">@else<span class="brand-mark" aria-hidden="true"><span></span></span><span class="txt"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>{{ __('My Learning') }}</small></span>@endif
            </a>
            <button type="button" class="stu-icon-btn stu-close" @click="closeSide" aria-label="{{ __('Close menu') }}">{!! icon('x') !!}</button>
        </div>
        @if ($me)
        <div class="stu-me">
            <span class="av">@if ($me->avatar)<img src="{{ media($me->avatar) }}" alt="">@else{{ initials($me->name) }}@endif</span>
            <div><strong>{{ $me->name }}</strong><small>{{ $me->phone ?: $me->email }}</small></div>
        </div>
        @endif
        @include('site.partials.panel-nav', ['unread' => $unread])
    </aside>
    <div class="stu-backdrop" @click="closeSide"></div>

    <div class="stu-main">
        <header class="stu-top">
            <button type="button" class="stu-icon-btn stu-burger" @click="openSide" :aria-expanded="sideOpen" aria-label="{{ __('Open menu') }}">{!! icon('menu') !!}</button>
            <form action="{{ $inQb ? route('qb.hub') : route('courses.index') }}" class="stu-search" role="search">
                {!! icon('search') !!}
                <input type="search" name="q" value="{{ $inQb ? request('q') : '' }}" placeholder="{{ $inQb ? __('Search question bank') : __('Search courses') }}" aria-label="{{ $inQb ? __('Search question bank') : __('Search courses') }}">
            </form>
            <div class="stu-top-right">
                <a href="{{ route('locale', is_bn() ? 'en' : 'bn') }}" class="stu-lang" title="{{ is_bn() ? 'English' : 'বাংলা' }}">{{ is_bn() ? 'EN' : 'বাং' }}</a>
                <a href="{{ route('home') }}" class="stu-icon-btn stu-hide-sm" title="{{ __('Website') }}">{!! icon('globe') !!}</a>
                <a href="{{ route('cart') }}" class="stu-icon-btn" title="{{ __('Cart') }}" aria-label="{{ __('Cart') }}">{!! icon('cart') !!}@if (cart_count())<b class="dot">{{ cart_count() }}</b>@endif</a>
                @auth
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
                @else
                <div class="stu-acct" x-data="dropdown" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="stu-acct-btn" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('Log in or sign up') }}">
                        <span class="stu-avatar stu-avatar-guest">{!! icon('user') !!}</span>
                        {!! icon('chevron-down', 'icon nb-me-caret') !!}
                    </button>
                    <div class="stu-acct-pop" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="stu-acct-head"><strong>{{ __('Welcome') }}</strong><small>{{ __('Log in to see your courses, exams and results.') }}</small></div>
                        <div class="nb-guest-acts">
                            <a href="{{ route('login') }}" class="btn btn-primary btn-block">{!! icon('log-in') !!} {{ __('Log in') }}</a>
                            <a href="{{ route('register') }}" class="btn btn-outline btn-block">{{ __('Sign up free') }}</a>
                        </div>
                        <div class="nb-prefs">@include('site.partials.reading-prefs')</div>
                    </div>
                </div>
                @endauth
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
    @auth
    <a href="{{ route('student.dashboard') }}" class="{{ request()->routeIs('student.dashboard') ? 'active' : '' }}">{!! icon('home') !!}<span>{{ __('Home') }}</span></a>
    <a href="{{ route('qb.hub') }}" class="{{ request()->routeIs('qb.*') && ! request()->routeIs('qb.fast*') ? 'active' : '' }}">{!! icon('zap') !!}<span>{{ __('Question Bank') }}</span></a>
    <a href="{{ route('qb.fast') }}" class="{{ request()->routeIs('qb.fast*', 'practice.*') ? 'active' : '' }}">{!! icon('play-circle') !!}<span>{{ __('Practice') }}</span></a>
    <a href="{{ route('student.courses') }}" class="{{ request()->routeIs('student.courses*', 'student.lessons.*') ? 'active' : '' }}">{!! icon('graduation') !!}<span>{{ __('Courses') }}</span></a>
    @else
    <a href="{{ route('home') }}">{!! icon('home') !!}<span>{{ __('Home') }}</span></a>
    <a href="{{ route('qb.hub') }}" class="{{ request()->routeIs('qb.*') && ! request()->routeIs('qb.fast*') ? 'active' : '' }}">{!! icon('zap') !!}<span>{{ __('Question Bank') }}</span></a>
    <a href="{{ route('qb.fast') }}" class="{{ request()->routeIs('qb.fast*', 'practice.*') ? 'active' : '' }}">{!! icon('play-circle') !!}<span>{{ __('Practice') }}</span></a>
    <a href="{{ route('login') }}">{!! icon('log-in') !!}<span>{{ __('Log in') }}</span></a>
    @endauth
    <button type="button" @click="openSide">{!! icon('menu') !!}<span>{{ __('More') }}</span></button>
</nav>

<div class="toast" data-toast role="status" aria-live="polite"></div>
<script src="{{ asset('assets/site/site.js') }}?v={{ filemtime(public_path('assets/site/site.js')) }}"></script>
<script src="{{ asset('assets/site/pwa.js') }}?v={{ filemtime(public_path('assets/site/pwa.js')) }}" defer></script>
<script src="{{ asset('assets/site/app.js') }}?v={{ filemtime(public_path('assets/site/app.js')) }}" defer></script>
<script src="{{ asset('assets/site/panel.js') }}?v={{ filemtime(public_path('assets/site/panel.js')) }}"></script>
@stack('alpine')
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
@stack('scripts')
</body>
</html>
