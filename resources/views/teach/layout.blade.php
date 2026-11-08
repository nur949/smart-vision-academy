<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', __('Dashboard')) | {{ __('Teacher panel') }}</title>
    @if (icon_url())
        <link rel="icon" type="image/png" href="{{ icon_url() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/mod-teach.css') }}?v={{ filemtime(public_path('assets/site/mod-teach.css')) }}">
    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var pref = 'system';
            try { pref = localStorage.getItem('sva-admin-theme') || 'system'; } catch (e) {}
            var dark = pref === 'dark' || (pref === 'system' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme-pref', pref);
        })();
    </script>
    @stack('head')
</head>
<body class="teach" x-data="panelShell" :class="bodyClass" @keydown.escape.window="closeSide">
@include('site.partials.impersonating')
@php
    $me = auth()->user();
    $openDoubts = cache()->remember('teach.doubts.'.$me->id, 120, fn () => \App\Services\TeacherStats::unansweredDoubts($me)->count());
    $nav = [
        [__('Dashboard'), 'teach.dashboard', 'home', 'teach.dashboard'],
        [__('My courses'), 'teach.courses.index', 'book-open', 'teach.courses.*', 'teach.lessons.*'],
        [__('Live classes'), 'teach.live', 'live', 'teach.live*'],
        [__('Question writing'), 'teach.questions.index', 'clipboard-check', 'teach.questions.*'],
        [__('Exams'), 'teach.exams.index', 'timer', 'teach.exams.*'],
        [__('Student progress'), 'teach.students', 'bar-chart', 'teach.students'],
        [__('Student questions'), 'teach.doubts', 'message', 'teach.doubts*'],
        [__('Announcements'), 'teach.announcements', 'bell', 'teach.announcements*'],
        [__('My payouts'), 'teach.payouts', 'wallet', 'teach.payouts'],
        [__('My public profile'), 'teach.profile', 'user', 'teach.profile*'],
    ];
@endphp
<div class="adm">
    <aside class="adm-side" id="adm-side" aria-label="{{ __('Teacher menu') }}">
        <div class="adm-brand">
            <a href="{{ route('teach.dashboard') }}">
                @if (logo_url())
                    <img src="{{ logo_url() }}" alt="{{ setting('site_name') }}" class="brand-logo-full logo-on-light">
                    <img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="" aria-hidden="true" class="brand-logo-full logo-on-dark">
                @else
                    <span class="brand-mark"><span></span></span>
                    <span class="txt"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>{{ __('Teacher panel') }}</small></span>
                @endif
            </a>
            <button type="button" class="adm-icon-btn adm-close" @click="closeSide" aria-label="{{ __('Close menu') }}">{!! icon('x') !!}</button>
        </div>
        <nav class="adm-nav">
            <div class="adm-sec">{{ __('Teacher panel') }}</div>
            @foreach ($nav as $item)
                @php $isActive = request()->routeIs(...array_slice($item, 3)); @endphp
                <a class="adm-link {{ $isActive ? 'active' : '' }}" href="{{ route($item[1]) }}" @if ($isActive) aria-current="page" @endif>{!! icon($item[2]) !!}<span>{{ $item[0] }}</span>@if ($item[1] === 'teach.doubts' && $openDoubts)<b class="adm-badge">{{ num($openDoubts) }}</b>@endif</a>
            @endforeach
        </nav>
        @include('site.partials.nav-scroll', ['panel' => 'teach'])
        <a class="adm-site-link" href="{{ route('admin.dashboard') }}">{!! icon('arrow-left') !!} {{ __('Admin panel') }}</a>
    </aside>
    <div class="adm-backdrop" @click="closeSide"></div>

    <div class="adm-main">
        <header class="adm-top d-print-none">
            <button type="button" class="adm-icon-btn adm-burger" @click="openSide" :aria-expanded="sideOpen" aria-label="{{ __('Open menu') }}">{!! icon('menu') !!}</button>
            <div class="teach-top-title">{{ __('Teacher panel') }}</div>
            <div class="adm-top-right">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="adm-icon-btn adm-hide-sm" title="{{ __('View website') }}">{!! icon('globe') !!}</a>
                <div class="dropdown">
                    <a href="#" class="adm-user" data-bs-toggle="dropdown" aria-label="{{ __('Open user menu') }}">
                        @if ($me->avatar)
                            <span class="av" style="background-image:url({{ media($me->avatar) }})"></span>
                        @else
                            <span class="av">{{ initials($me->name) }}</span>
                        @endif
                        <span class="nm"><strong>{{ $me->name }}</strong><small>{{ $me->designation ?: $me->roleLabel() }}</small></span>
                        {!! icon('chevron-down', 'icon nm') !!}
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <span class="dropdown-header">{{ $me->email }}</span>
                        <a href="{{ route('admin.profile') }}" class="dropdown-item">{!! icon('user') !!} {{ __('My profile and security') }}</a>
                        <a href="{{ route('admin.dashboard') }}" class="dropdown-item">{!! icon('grid') !!} {{ __('Admin panel') }}</a>
                        <div class="dropdown-divider"></div>
                        <div class="theme-pick" role="group" aria-label="{{ __('Theme') }}">
                            <span class="lbl">{{ __('Theme') }}</span>
                            <div class="seg">
                                <button type="button" data-theme-set="light">{!! icon('sun') !!}<span>{{ __('Light') }}</span></button>
                                <button type="button" data-theme-set="dark">{!! icon('moon') !!}<span>{{ __('Dark') }}</span></button>
                                <button type="button" data-theme-set="system">{!! icon('monitor') !!}<span>{{ __('System') }}</span></button>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="dropdown-item text-danger">{!! icon('log-out') !!} {{ __('Sign out') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="adm-head d-print-none">
            <div class="adm-head-text">
                <div class="adm-pretitle">@yield('pretitle', __('Teacher panel'))</div>
                <h1 class="adm-title">@yield('title', __('Dashboard'))</h1>
            </div>
            <div class="btn-list adm-actions">@yield('actions')</div>
        </div>

        <main class="adm-body">
            @include('admin.partials.alerts')
            @yield('content')
        </main>

        <footer class="adm-foot d-print-none">
            <span>&copy; {{ now()->year }} {{ setting('site_name') }}</span>
            <span>Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js"></script>
@stack('scripts')
<script src="{{ asset('assets/site/mod-teach.js') }}?v={{ filemtime(public_path('assets/site/mod-teach.js')) }}"></script>
<script src="{{ asset('assets/site/panel.js') }}?v={{ filemtime(public_path('assets/site/panel.js')) }}"></script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
</body>
</html>
