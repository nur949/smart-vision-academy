<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $siteName = setting('site_name', 'Smart Vision Academy');
        $pageTitle = trim($__env->yieldContent('title'));
        $fullTitle = $pageTitle ? $pageTitle.' | '.$siteName : (setting('seo_title') ?: $siteName.' | '.__(setting('site_tagline', 'Nursing coaching, exams and publications')));
        $metaDesc = trim($__env->yieldContent('description')) ?: __(setting('seo_description', 'Nursing admission, BNMC licensing and recruitment coaching, online model tests and nursing books from Smart Vision Academy.'));
        $ogImage = trim($__env->yieldContent('og_image')) ?: (media(setting('og_image')) ?: logo_url());
        $canonical = trim($__env->yieldContent('canonical')) ?: url()->current();
    @endphp
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 300) }}">
    @if (setting('seo_keywords'))<meta name="keywords" content="{{ setting('seo_keywords') }}">@endif
    <link rel="canonical" href="{{ $canonical }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 300) }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:site_name" content="{{ $siteName }}">
    @if ($ogImage)<meta property="og:image" content="{{ $ogImage }}">@endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0A0118">
    @if (setting('gsc_verification'))<meta name="google-site-verification" content="{{ setting('gsc_verification') }}">@endif
    @if (icon_url())
        <link rel="icon" type="image/png" href="{{ icon_url() }}">
        <link rel="apple-touch-icon" href="{{ icon_url() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    <link rel="manifest" href="{{ route('manifest') }}">
    @if (config('services.webpush.public_key'))<meta name="vapid-key" content="{{ config('services.webpush.public_key') }}">@endif
    @stack('robots')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/home.css') }}?v={{ filemtime(public_path('assets/site/home.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/navbar.css') }}?v={{ filemtime(public_path('assets/site/navbar.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/theme.css') }}?v={{ filemtime(public_path('assets/site/theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/qb.css') }}?v={{ filemtime(public_path('assets/site/qb.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/more.css') }}?v={{ filemtime(public_path('assets/site/more.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/unify.css') }}?v={{ filemtime(public_path('assets/site/unify.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/color.css') }}?v={{ filemtime(public_path('assets/site/color.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/core.css') }}?v={{ filemtime(public_path('assets/site/core.css')) }}">
    {{-- Night theme: generated dark surfaces for the older layers, then the theme itself. Light mode recolours it (ph-light.css). --}}
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-auto.css') }}?v={{ filemtime(public_path('assets/site/ph-auto.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-theme.css') }}?v={{ filemtime(public_path('assets/site/ph-theme.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-courses.css') }}?v={{ filemtime(public_path('assets/site/ph-courses.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-shop.css') }}?v={{ filemtime(public_path('assets/site/ph-shop.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-qb.css') }}?v={{ filemtime(public_path('assets/site/ph-qb.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-pages.css') }}?v={{ filemtime(public_path('assets/site/ph-pages.css')) }}">
    {{-- Apply the reader's saved text size and light/dark choice before the first paint; ph-light.css holds the light colours. --}}
    <script nonce="{{ $cspNonce ?? '' }}">(function(){try{var d=document.documentElement,f=localStorage.getItem('sva-font'),t=localStorage.getItem('sva-theme');if(f)d.setAttribute('data-font',f);if(t==='light')d.setAttribute('data-theme','light');if(sessionStorage.getItem('sva-nav')){sessionStorage.removeItem('sva-nav');d.classList.add('is-arriving');}}catch(e){}})();</script>
    @stack('head')
    <link rel="stylesheet" href="{{ asset('assets/site/ph-light.css') }}?v={{ filemtime(public_path('assets/site/ph-light.css')) }}">
    @if ($ga = setting('ga_id'))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
        <script nonce="{{ $cspNonce ?? '' }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $ga }}');</script>
    @endif
    @if ($px = setting('fb_pixel_id'))
        <script nonce="{{ $cspNonce ?? '' }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{{ preg_replace('/\D/', '', $px) }}');fbq('track','PageView');</script>
    @endif
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode(['@'.'context' => 'https://schema.org', '@type' => 'EducationalOrganization', 'name' => $siteName, 'url' => url('/'), 'logo' => logo_url(), 'email' => setting('email'), 'telephone' => setting('phone'), 'address' => setting('address')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
</head>
<body class="@yield('body_class') lang-{{ app()->getLocale() }}" @auth data-signed-in @endauth>
{{-- Page change cover: shown while leaving for another page of the site and faded out on arrival (site.js). --}}
<div class="page-loader" aria-hidden="true">
    <div class="page-loader-mark">
        @if (logo_url())
            {{-- Night design shows the light logo variant when one is set, as the header does. --}}
            @if (setting('logo_light'))<img src="{{ media(setting('logo_light')) }}" alt="" class="pl-on-dark" width="900" height="398" decoding="async">@endif
            <img src="{{ logo_url() }}" alt="" class="{{ setting('logo_light') ? 'pl-on-light' : '' }}" width="900" height="398" decoding="async">
        @endif
        <span class="page-loader-bar"><span></span></span>
    </div>
</div>
@include('site.partials.impersonating')
@php
    // The coaching WhatsApp Business link wins; otherwise a plain number opens a chat.
    $waLink = setting('whatsapp_coaching_link') ?: (setting('whatsapp') ? 'https://wa.me/'.preg_replace('/\D/', '', setting('whatsapp')) : null);
@endphp
<a href="#main" class="skip-link">{{ __('Skip to content') }}</a>

@php
    $me = auth()->user();
    $meFirst = $me ? (\Illuminate\Support\Str::before($me->name, ' ') ?: $me->name) : null;
    $meUnread = $me ? $me->unreadNotifications()->count() : 0;
    $latestNotice = \App\Models\Notice::current()->max('created_at');
    $noticeSeen = $me?->notices_seen_at ?? request()->cookie('notices_seen');
    $noticeDot = $latestNotice && (! $noticeSeen || \Illuminate\Support\Carbon::parse($latestNotice)->gt(\Illuminate\Support\Carbon::parse($noticeSeen)));
    $otherLocale = is_bn() ? 'en' : 'bn';
    // Menu groups shared by the desktop dropdowns and the phone drawer. Feature pages appear once their module is installed.
    $navLink = fn (string $route, string $icon, string $label) => Route::has($route) ? [$route, $icon, $label] : null;
    $navCoaching = array_filter([
        $navLink('guide.schedule', 'calendar', 'Live class schedule'),
        $navLink('courses.fees', 'receipt', 'Course fees'),
        $navLink('branch.index', 'map-pin', 'Branches'),
    ]);
    // Question bank menu in three columns, like Coaching: the four category groups, the ways to browse, then practice.
    $qbGroupIcons = ['admission' => 'graduation', 'jobs' => 'briefcase', 'academic' => 'book-open', 'licensing' => 'award'];
    $navQbGroups = Route::has('qb.papers') ? collect(\App\Models\QbCategory::GROUPS)->map(fn ($label, $key) => [
        route('qb.papers', ['group' => $key]), $qbGroupIcons[$key] ?? 'clipboard', is_bn() ? (\App\Models\QbCategory::GROUPS_BN[$key] ?? $label) : $label,
    ])->values()->all() : [];
    // Programme shortcuts across admission and academic papers (papers filter by ?programme=id).
    if (Route::has('qb.papers')) {
        $qbProgrammes = cache()->remember('nav.qb.programmes', 3600, fn () => \App\Models\Programme::whereIn('slug', ['post-basic', 'mph-msn'])->pluck('id', 'slug')->all());
        if (isset($qbProgrammes['post-basic'])) {
            $navQbGroups[] = [route('qb.papers', ['programme' => $qbProgrammes['post-basic']]), 'layers', __('Post Basic')];
        }
        if (isset($qbProgrammes['mph-msn'])) {
            $navQbGroups[] = [route('qb.papers', ['programme' => $qbProgrammes['mph-msn']]), 'stethoscope', __('MSN / MPH')];
        }
    }
    $navQbBrowse = array_filter([
        $navLink('qb.institutions', 'building', 'Institution-wise'),
        $navLink('qb.posts', 'users', 'Post-wise'),
        $navLink('qb.subjects', 'book', 'Subject-wise'),
        $navLink('jobprep.index', 'target', 'Job Assistant'),
        $navLink('guide.syllabus', 'list', 'Syllabus explorer'),
    ]);
    $navQbPractice = array_filter([
        $navLink('exampro.hub', 'timer', 'Exam System'),
        $navLink('exampro.daily', 'zap', 'Daily 10 MCQ'),
        $navLink('exampro.free', 'clipboard-check', 'Weekly free model test'),
        $navLink('exampro.scholarship', 'award', 'Scholarship test'),
        $navLink('osce.index', 'stethoscope', 'OSCE practice'),
        Route::has('challenge.index') && (string) setting('challenge_enabled', '1') === '1' ? $navLink('challenge.index', 'trophy', 'Challenge') : null,
        $navLink('engage.leaderboard', 'trophy', 'Weekly leaderboard'),
        $navLink('tools.index', 'ruler', 'Study Tools'),
    ]);
    $navJobs = array_filter([
        $navLink('jobs.index', 'search', 'Find Jobs'),
        $navLink('jobs.saved', 'heart', 'Saved Jobs'),
        $navLink('jobs.tracker', 'clipboard-check', 'My Applications'),
        $navLink('jobs.resources', 'file-text', 'CV & Application Resources'),
        $navLink('employers.index', 'building', 'Employers'),
        $navLink('employer.register', 'plus', 'Post a job (employers)'),
        $navLink('examcal.index', 'calendar', 'Exam calendar'),
        $navLink('govnotice.index', 'flag', 'Govt notices'),
        $navLink('salary.index', 'wallet', 'Nurse salary scale'),
        $navLink('abroad.index', 'plane', 'Abroad guide'),
    ]);
    $navJobSectors = Route::has('jobs.index') ? collect(\App\Models\JobPost::MENU_SECTORS)->map(fn ($item, $key) => [route('jobs.index', ['category' => $key]), ...$item])->values()->all() : [];
    $navMore = array_filter([
        'Learn' => array_filter([
            $navLink('resources.index', 'file-text', 'Free Resources'),
            $navLink('blog.index', 'pen', 'Blog and study tips'),
            $navLink('gk.index', 'book', 'GK Affairs'),
            $navLink('news.index', 'image', 'News & Activities'),
        ]),
        'Community' => array_filter([
            $navLink('community.index', 'users', 'Community'),
            $navLink('forum.index', 'message', 'Doubt forum'),
            $navLink('webinars.index', 'video', 'Weekly webinar'),
            $navLink('stories.index', 'star', 'Success stories'),
            $navLink('stories.results', 'bar-chart', 'Results'),
            $navLink('alumni.index', 'globe', 'Where our students are now'),
        ]),
        'Academy' => array_filter([
            $navLink('notices.index', 'bell', 'Notices'),
            $navLink('about', 'building', 'About Us'),
            $navLink('faq', 'help', 'FAQ'),
            $navLink('links.index', 'qr', 'Official Links & QR'),
            $navLink('contact', 'phone', 'Contact'),
        ]),
    ]);
@endphp

<header class="site-header tn" data-header>
    <div class="container tn-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="{{ $siteName }}">
            @if (logo_url())
                <img src="{{ logo_url() }}" alt="{{ $siteName }}" class="brand-logo-full logo-on-light" width="900" height="398">
                @if (setting('logo_light'))<img src="{{ media(setting('logo_light')) }}" alt="" class="brand-logo-full logo-on-dark" width="900" height="398" aria-hidden="true">@endif
            @else
                <span class="brand-mark" aria-hidden="true"><span></span></span>
                <span class="brand-text"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>Academy</small></span>
            @endif
        </a>

        {{-- Live search: inline box on desktop; on smaller screens the icon opens the same box under the header (no page load). --}}
        <div class="tn-search" x-data="navSearch" :class="boxClass" @click.outside="close" @keydown.escape="close">
            <button type="button" class="icon-btn tn-search-ic" @click="toggle" :aria-expanded="expandedAttr" aria-label="{{ __('Search') }}">{!! icon('search') !!}</button>
            <div class="tn-search-pop">
            <form action="{{ route('search') }}" method="GET" role="search" class="tn-search-box" @keydown="onKey">
                {!! icon('search') !!}
                <input type="search" name="q" x-ref="input" @input="onInput" @focus="openPanel" placeholder="{{ __('Search courses...') }}" autocomplete="off" aria-label="{{ __('Search courses...') }}">
            </form>
            <div class="tn-results" x-show="showPanel" x-cloak @keydown="onKey">
                <div class="nb-loading" x-show="loading">{{ __('Searching...') }}</div>
                <template x-for="g in groups" :key="g.label">
                    <div class="nb-group">
                        <div class="nb-group-title" x-text="g.label"></div>
                        <template x-for="it in g.items" :key="it.url">
                            <a :href="it.url" class="nb-sug" data-sug><span class="ph"><img :src="it.img" alt="" x-show="it.img"></span><span class="tx"><strong x-text="it.title"></strong><small x-text="it.meta"></small></span></a>
                        </template>
                    </div>
                </template>
                <div class="nb-empty" x-show="showEmpty">{{ __('No match. Try another word.') }}</div>
                <a :href="allUrl" class="nb-all" x-show="hasResults" data-sug>{{ __('See all results') }} {!! icon('arrow-right') !!}</a>
            </div>
            </div>
        </div>

        <nav class="tn-nav" aria-label="{{ __('Main menu') }}">
            <div class="nav-item has-drop">
                <a href="{{ route('courses.index') }}" class="nav-link {{ request()->routeIs('courses.*') ? 'active' : '' }}">{{ __('Coaching') }} {!! icon('chevron-down', 'icon caret') !!}</a>
                <div class="drop drop-wide drop-2">
                    <div class="drop-col">
                        <span class="drop-h">{{ __('Courses') }}</span>
                        <a href="{{ route('courses.index') }}">{!! icon('grid') !!} {{ __('All courses') }}</a>
                        @foreach ($navCategories ?? [] as $cat)
                            <a href="{{ route('courses.index', ['category' => $cat->slug]) }}">{!! icon($cat->icon ?? 'graduation') !!} {{ $cat->label() }}</a>
                        @endforeach
                        <a href="{{ route('courses.index', ['programme' => 'post-basic']) }}">{!! icon('layers') !!} {{ __('Post Basic') }}</a>
                    </div>
                    @if ($navCoaching)
                        <div class="drop-col">
                            <span class="drop-h">{{ __('Plan and join') }}</span>
                            @foreach ($navCoaching as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ __($label) }}</a>@endforeach
                        </div>
                    @endif
                </div>
            </div>
            <a href="{{ route('books.index') }}" class="nav-link {{ request()->routeIs('books.*', 'cart', 'checkout') ? 'active' : '' }}">{{ __('Publications') }}</a>
            <div class="nav-item has-drop">
                <a href="{{ route('qb.hub') }}" class="nav-link {{ request()->routeIs('qb.*', 'practice.*', 'exams.*', 'exampro.*', 'engage.*', 'tools.*') ? 'active' : '' }}">{{ __('Question Bank & Practice') }} {!! icon('chevron-down', 'icon caret') !!}</a>
                <div class="drop drop-wide">
                    <div class="drop-col">
                        <span class="drop-h">{{ __('Question bank') }}</span>
                        <a href="{{ route('qb.hub') }}">{!! icon('grid') !!} {{ __('All question banks') }}</a>
                        @foreach ($navQbGroups as [$href, $ic, $label])<a href="{{ $href }}">{!! icon($ic) !!} {{ $label }}</a>@endforeach
                    </div>
                    <div class="drop-col">
                        <span class="drop-h">{{ __('Browse by') }}</span>
                        @foreach ($navQbBrowse as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ __($label) }}</a>@endforeach
                    </div>
                    <div class="drop-col">
                        <span class="drop-h">{{ __('Practice and exams') }}</span>
                        @foreach ($navQbPractice as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ __($label) }}</a>@endforeach
                    </div>
                </div>
            </div>
            <div class="nav-item has-drop">
                <a href="{{ route('jobs.index') }}" class="nav-link {{ request()->routeIs('jobs.*', 'examcal.*', 'govnotice.*', 'salary.*', 'abroad.*') ? 'active' : '' }}">{{ __('nav.jobs') }} {!! icon('chevron-down', 'icon caret') !!}</a>
                @php
                    // Three columns: finding a job, the student's own job search, then guides and notices.
                    $jobCols = [
                        'Find a job' => array_values(array_filter($navJobs, fn ($l) => $l[0] === 'jobs.index')),
                        'My job search' => array_values(array_filter($navJobs, fn ($l) => in_array($l[0], ['jobs.saved', 'jobs.tracker', 'jobs.resources', 'employers.index', 'employer.register'], true))),
                        'Guides and notices' => array_values(array_filter($navJobs, fn ($l) => in_array($l[0], ['examcal.index', 'govnotice.index', 'salary.index', 'abroad.index'], true))),
                    ];
                @endphp
                <div class="drop drop-wide">
                    @foreach ($jobCols as $heading => $links)
                        @if ($links || ($heading === 'Find a job' && $navJobSectors))
                            <div class="drop-col">
                                <span class="drop-h">{{ __($heading) }}</span>
                                @foreach ($links as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ __($label) }}</a>@endforeach
                                @if ($heading === 'Find a job')
                                    @foreach ($navJobSectors as [$href, $sic, $slabel])<a href="{{ $href }}">{!! icon($sic) !!} {{ __($slabel) }}</a>@endforeach
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
            <a href="{{ route('career') }}" class="nav-link {{ request()->routeIs('career*', 'services.*', 'research') ? 'active' : '' }}">{{ __('nav.career') }}</a>
            <a href="{{ route('trainings.index') }}" class="nav-link {{ request()->routeIs('trainings.*') ? 'active' : '' }}">{{ __('nav.training') }}</a>
            <div class="nav-item has-drop">
                <button type="button" class="nav-link {{ request()->routeIs('resources.*', 'news.*', 'notices.*', 'about', 'links.*', 'contact', 'faq', 'gk.*', 'blog.*', 'community.*', 'forum.*', 'webinars.*', 'stories.*', 'alumni.*') ? 'active' : '' }}">{{ __('More') }}@if ($noticeDot)<i class="tn-dot"></i>@endif {!! icon('chevron-down', 'icon caret') !!}</button>
                <div class="drop drop-wide">
                    @foreach ($navMore as $group => $links)
                        <div class="drop-col">
                            <span class="drop-h">{{ __($group) }}</span>
                            @foreach ($links as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ __($label) }}@if ($r === 'notices.index' && $noticeDot)<i class="tn-dot"></i>@endif</a>@endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </nav>

        <div class="tn-actions">
            <a href="{{ route('locale', $otherLocale) }}" class="tn-lang" title="{{ $otherLocale === 'en' ? __('Switch to English') : 'বাংলায় দেখুন' }}">{{ $otherLocale === 'en' ? 'EN' : 'বাং' }}</a>

            <div class="nb-pop-wrap" x-data="miniCart" data-cart-initial="{{ cart_count() }}" @keydown.escape.window="close" @click.outside="close">
                <button type="button" class="icon-btn cart-btn" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('Cart') }}">{!! icon('cart') !!}<span class="cart-count" data-cart-count x-text="count" x-show="hasCount" @if (! cart_count()) hidden @endif>{{ cart_count() }}</span></button>
                <div class="nb-pop nb-cart" x-show="open" x-transition.origin.top.right x-cloak>
                    <div class="nb-pop-head"><strong>{{ __('Your cart') }}</strong><a href="{{ route('cart') }}">{{ __('Open cart') }}</a></div>
                    <div class="nb-loading" x-show="loading">{{ __('Loading...') }}</div>
                    <div class="nb-empty" x-show="isEmpty">{!! icon('cart') !!}<span>{{ __('Your cart is empty.') }}</span><a href="{{ route('books.index') }}" class="btn btn-sm btn-accent">{{ __('Visit Publications') }}</a></div>
                    <template x-for="it in items" :key="it.id">
                        <div class="nb-cart-row">
                            <a :href="it.url" class="ph"><img :src="it.img" alt="" x-show="it.img"></a>
                            <div class="tx"><a :href="it.url" x-text="it.title"></a><small><span x-text="it.qty"></span> × <span x-text="it.price"></span></small></div>
                            <button type="button" class="rm" :data-id="it.id" @click="remove" aria-label="{{ __('Remove') }}">{!! icon('x') !!}</button>
                        </div>
                    </template>
                    <div class="nb-cart-foot" x-show="hasCount">
                        <div><span>{{ __('Subtotal') }}</span><strong x-text="subtotal"></strong></div>
                        <a href="{{ route('checkout') }}" class="btn btn-accent btn-block">{{ __('Checkout') }} {!! icon('arrow-right') !!}</a>
                    </div>
                </div>
            </div>

            @auth
                <div class="nb-pop-wrap" x-data="notifBell" data-unread="{{ $meUnread }}" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="icon-btn" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('Notifications') }}">{!! icon('bell') !!}<span class="cart-count" x-show="hasUnread" x-text="unread" @if (! $meUnread) hidden @endif>{{ num($meUnread) }}</span></button>
                    <div class="nb-pop nb-notif" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="nb-pop-head"><strong>{{ __('Notifications') }}</strong><a href="{{ route('student.notifications') }}">{{ __('View all') }}</a></div>
                        <div class="nb-empty" x-show="isEmpty">{!! icon('bell') !!}<span>{{ __('No notifications yet.') }}</span></div>
                        <template x-for="n in items">
                            <a :href="n.url" class="nb-notif-row"><strong x-text="n.title"></strong><span x-text="n.message"></span><small x-text="n.at"></small></a>
                        </template>
                    </div>
                </div>

                <div class="nb-pop-wrap" x-data="dropdown" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="nav-av-btn" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('My account') }}" title="{{ $me->name }}">
                        @include('site.partials.nav-avatar', ['user' => $me])
                    </button>
                    <div class="nb-pop nb-user" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="nb-user-head">
                            @include('site.partials.nav-avatar', ['user' => $me])
                            <div>
                                <strong>{{ $me->name }}</strong><small>{{ $me->email ?: $me->phone }}</small>
                                @include('site.partials.account-badges', ['me' => $me])
                            </div>
                        </div>
                        @if ($me->isStaff())
                            <a href="{{ route('admin.dashboard') }}" class="nb-item">{!! icon('grid') !!} {{ __('Admin panel') }}</a>
                            <a href="{{ route('admin.profile') }}" class="nb-item">{!! icon('user') !!} {{ __('Profile and security') }}</a>
                        @elseif ($me->isEmployer())
                            <a href="{{ route('employer.dashboard') }}" class="nb-item">{!! icon('grid') !!} {{ __('Employer dashboard') }}</a>
                            <a href="{{ route('employer.jobs') }}" class="nb-item">{!! icon('briefcase') !!} {{ __('My jobs') }}</a>
                            <a href="{{ route('employer.jobs.create') }}" class="nb-item">{!! icon('plus') !!} {{ __('Post a job') }}</a>
                            <a href="{{ route('employer.profile') }}" class="nb-item">{!! icon('building') !!} {{ __('Company profile') }}</a>
                            <a href="{{ route('student.notifications') }}" class="nb-item">{!! icon('bell') !!} {{ __('Notifications') }} @if ($meUnread)<b>{{ num($meUnread) }}</b>@endif</a>
                        @else
                            @include('site.partials.account-links', ['me' => $me, 'item' => 'nb-item', 'unread' => $meUnread])
                        @endif
                        <div class="nb-prefs">@include('site.partials.reading-prefs')</div>
                        <form method="POST" action="{{ route('logout') }}" class="nb-out">@csrf<button class="nb-item">{!! icon('log-out') !!} {{ __('Log out') }}</button></form>
                    </div>
                </div>
            @else
                {{-- Visitors get one account menu too: sign in, sign up and the reading settings. --}}
                <div class="nb-pop-wrap" x-data="dropdown" @keydown.escape.window="close" @click.outside="close">
                    <button type="button" class="nav-av-btn nb-guest" @click="toggle" :aria-expanded="expanded" aria-label="{{ __('Log in or sign up') }}" title="{{ __('Log in or sign up') }}">
                        @include('site.partials.nav-avatar', ['user' => null])
                    </button>
                    <div class="nb-pop nb-user" x-show="open" x-transition.origin.top.right x-cloak>
                        <div class="nb-user-head">
                            @include('site.partials.nav-avatar', ['user' => null])
                            <div><strong>{{ __('Welcome') }}</strong><small>{{ __('Log in to see your courses, exams and results.') }}</small></div>
                        </div>
                        <div class="nb-guest-acts">
                            <a href="{{ route('login') }}" class="btn btn-primary btn-block">{!! icon('log-in') !!} {{ __('Log in') }}</a>
                            <a href="{{ route('register') }}" class="btn btn-outline btn-block">{{ __('Sign up free') }}</a>
                        </div>
                        <div class="nb-prefs">@include('site.partials.reading-prefs')</div>
                    </div>
                </div>
            @endauth
            <button type="button" class="icon-btn menu-btn" data-drawer-open aria-label="{{ __('Open menu') }}">{!! icon('menu') !!}</button>
        </div>
    </div>
</header>

<div class="drawer" data-drawer aria-hidden="true">
    <div class="drawer-backdrop" data-drawer-close></div>
    <aside class="drawer-panel" role="dialog" aria-label="{{ __('Menu') }}">
        <div class="drawer-head">
            @if (logo_url())<img src="{{ logo_url() }}" alt="{{ $siteName }}" class="brand-logo-full" width="900" height="398" loading="lazy">@else<span class="brand-text"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>Academy</small></span>@endif
            <button type="button" class="icon-btn" data-drawer-close aria-label="{{ __('Close menu') }}">{!! icon('x') !!}</button>
        </div>
        <form action="{{ route('search') }}" method="GET" class="drawer-search">{!! icon('search') !!}<input type="search" name="q" placeholder="{{ __('Search courses...') }}" aria-label="{{ __('Search courses...') }}"></form>
        <nav class="drawer-nav">
            @auth
                @unless ($me->isStaff())<a href="{{ $me->homeUrl() }}">{!! icon('home') !!} {{ __('Dashboard') }}</a>@endunless
            @endauth
            <details>
                <summary>{!! icon('graduation') !!} {{ __('All courses') }} {!! icon('chevron-down', 'icon caret') !!}</summary>
                <a href="{{ route('courses.index') }}" class="sub">{{ __('All courses') }}</a>
                @foreach ($navCategories as $group)
                    <a href="{{ route('courses.index', ['category' => $group->slug]) }}" class="sub">{{ $group->label() }}</a>
                @endforeach
                <a href="{{ route('courses.index', ['programme' => 'post-basic']) }}" class="sub">{{ __('Post Basic') }}</a>
                @foreach ($navCoaching as [$r, $ic, $label])<a href="{{ route($r) }}" class="sub">{{ __($label) }}</a>@endforeach
            </details>
            <a href="{{ route('home') }}">{!! icon('home') !!} {{ __('Home') }}</a>
            <a href="{{ route('books.index') }}">{!! icon('book') !!} {{ __('Publications') }}</a>
            <details>
                <summary>{!! icon('clipboard') !!} {{ __('Question Bank & Practice') }} {!! icon('chevron-down', 'icon caret') !!}</summary>
                <a href="{{ route('qb.hub') }}" class="sub">{{ __('All question banks') }}</a>
                @foreach ($navQbGroups as [$href, $ic, $label])<a href="{{ $href }}" class="sub">{{ $label }}</a>@endforeach
                @foreach ($navQbBrowse as [$r, $ic, $label])<a href="{{ route($r) }}" class="sub">{{ __($label) }}</a>@endforeach
                @foreach ($navQbPractice as [$r, $ic, $label])<a href="{{ route($r) }}" class="sub">{{ __($label) }}</a>@endforeach
            </details>
            <details>
                <summary>{!! icon('briefcase') !!} {{ __('Jobs & Recruitment') }} {!! icon('chevron-down', 'icon caret') !!}</summary>
                @foreach ($navJobs as [$r, $ic, $label])
                    <a href="{{ route($r) }}" class="sub">{{ __($label) }}</a>
                    @if ($r === 'jobs.index')
                        @foreach ($navJobSectors as [$href, $sic, $slabel])<a href="{{ $href }}" class="sub">{{ __($slabel) }}</a>@endforeach
                    @endif
                @endforeach
            </details>
            <a href="{{ route('career') }}">{!! icon('compass') !!} {{ __('Career & Research') }}</a>
            <a href="{{ route('trainings.index') }}">{!! icon('award') !!} {{ __('Professional Training') }}</a>
            <details>
                <summary>{!! icon('grid') !!} {{ __('More') }}@if ($noticeDot)<i class="tn-dot"></i>@endif {!! icon('chevron-down', 'icon caret') !!}</summary>
                @foreach ($navMore as $group => $links)
                    @foreach ($links as [$r, $ic, $label])<a href="{{ route($r) }}" class="sub">{{ __($label) }}</a>@endforeach
                @endforeach
            </details>
            <a href="{{ route('locale', $otherLocale) }}">{!! icon('globe') !!} {{ $otherLocale === 'en' ? 'English' : 'বাংলা' }}</a>
        </nav>
        <div class="drawer-prefs">@include('site.partials.reading-prefs')</div>
        <div class="drawer-foot">
            @auth
                <a href="{{ $me->isStaff() ? route('admin.dashboard') : $me->homeUrl() }}" class="btn btn-primary btn-block">{!! icon('graduation') !!} {{ __('Dashboard') }}</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary btn-block">{{ __('Sign up free') }}</a>
                <a href="{{ route('login') }}" class="btn btn-outline btn-block">{{ __('Log in') }}</a>
            @endauth
        </div>
    </aside>
</div>

<main id="main">
    @if (session('success') || session('error') || session('status'))
        <div class="container">
            <div class="flash {{ session('error') ? 'flash-error' : 'flash-ok' }}" role="status">
                {!! icon(session('error') ? 'alert' : 'check-circle') !!}
                <span>{{ session('success') ?? session('error') ?? session('status') }}</span>
            </div>
        </div>
    @endif
    @yield('content')
</main>

<footer class="site-footer tf">
    <div class="container">
        <div class="tf-grid">
            <div class="tf-about">
                <a href="{{ route('home') }}" class="brand">
                    @if (logo_url())<img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="{{ $siteName }}" class="brand-logo-full tf-logo-dark" width="900" height="398" loading="lazy"><img src="{{ logo_url() }}" alt="" aria-hidden="true" class="brand-logo-full tf-logo-light" width="900" height="398" loading="lazy">@else<span class="brand-text"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>Academy</small></span>@endif
                </a>
                <p>{{ __('Nursing admission and health job preparation, everything in one platform.') }}</p>
                {{-- App badges appear only once a real store link is set in Site settings. --}}
                @if (setting('app_android_url') || setting('app_ios_url'))
                    <div class="tf-apps">
                        @if (setting('app_android_url'))<a href="{{ setting('app_android_url') }}" target="_blank" rel="noopener" class="tf-app">{!! icon('smartphone') !!}<span><small>{{ __('Get it on') }}</small><b>Google Play</b></span></a>@endif
                        @if (setting('app_ios_url'))<a href="{{ setting('app_ios_url') }}" target="_blank" rel="noopener" class="tf-app">{!! icon('smartphone') !!}<span><small>{{ __('Download on the') }}</small><b>App Store</b></span></a>@endif
                    </div>
                @endif
            </div>
            <div>
                <h3>{{ __('Sections') }}</h3>
                <a href="{{ route('courses.index') }}">{{ __('Coaching') }}</a>
                <a href="{{ route('books.index') }}">{{ __('Publications') }}</a>
                <a href="{{ route('qb.hub') }}">{{ __('Question Bank & Practice') }}</a>
                <a href="{{ route('jobs.index') }}">{{ __('Jobs & Recruitment') }}</a>
                <a href="{{ route('career') }}">{{ __('Career & Research') }}</a>
                <a href="{{ route('trainings.index') }}">{{ __('Professional Training') }}</a>
                <a href="{{ route('resources.index') }}">{{ __('Free Resources') }}</a>
                <a href="{{ route('orders.track') }}">{{ __('Track an order') }}</a>
            </div>
            <div>
                <h3>{{ __('Academy') }}</h3>
                <a href="{{ route('about') }}">{{ __('About Us') }}</a>
                <a href="{{ route('faq') }}">{{ __('FAQ') }}</a>
                <a href="{{ route('news.index') }}">{{ __('News & Activities') }}</a>
                <a href="{{ route('notices.index') }}">{{ __('Notices') }}</a>
                <a href="{{ route('links.index') }}">{{ __('Official Links & QR') }}</a>
                <a href="{{ route('contact') }}">{{ __('Contact') }}</a>
                @foreach ($footerPages as $p)<a href="{{ route('page', $p->slug) }}">{{ __($p->title) }}</a>@endforeach
            </div>
            <div class="tf-contact">
                <h3>{{ __('Contact us') }}</h3>
                @if (setting('phone'))<p>{!! icon('phone') !!} <a href="{{ phone_href(setting('phone')) }}">{{ phone_display(setting('phone')) }}</a></p>@endif
                @if (setting('email'))<p>{!! icon('mail') !!} <a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></p>@endif
                @if (setting('address'))<p>{!! icon('map-pin') !!} <span>{{ setting('address') }}</span></p>@endif
                @foreach (cache()->remember('footer_branches_v2', 600, fn () => \App\Models\Branch::active()->ordered()->get()->map(fn ($b) => ['name' => $b->name, 'name_bn' => $b->name_bn, 'phone' => $b->phone])->all()) as $fb)
                    <p class="tf-branch">{!! icon('building') !!} <span><b>{{ is_bn() && $fb['name_bn'] ? $fb['name_bn'] : $fb['name'] }}</b>@if ($fb['phone']) · <a href="{{ phone_href($fb['phone']) }}">{{ phone_display($fb['phone']) }}</a>@endif</span></p>
                @endforeach
                <div class="socials">
                    @foreach (['facebook' => 'facebook', 'facebook_publications' => 'facebook', 'youtube' => 'youtube', 'linkedin' => 'linkedin'] as $key => $ic)
                        @if (setting($key))<a href="{{ setting($key) }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}">{!! icon($ic) !!}</a>@endif
                    @endforeach
                    @if ($waLink)<a href="{{ $waLink }}" target="_blank" rel="noopener" aria-label="WhatsApp">{!! icon('whatsapp') !!}</a>@endif
                </div>
            </div>
        </div>
        <div class="footer-pay">
            <span class="lbl">{{ __('Pay with') }}</span>
            <div class="pay-logos">
                @foreach ($footerPayments as $pm)
                    <span class="pm" title="{{ __($pm->name) }}">@if ($pm->logo)<img src="{{ media($pm->logo) }}" alt="{{ __($pm->name) }}" width="72" height="36" loading="lazy">@else{{ __($pm->name) }}@endif</span>
                @endforeach
                @if (setting('cod_enabled'))<span class="pm" title="{{ __('Cash on delivery (printed books only)') }}"><img src="{{ asset('uploads/seed/payments/cod.svg') }}" alt="{{ __('Cash on delivery') }}" width="72" height="36" loading="lazy"></span>@endif
            </div>
            @if (setting('cod_enabled'))<small class="pay-note">{{ __('Cash on delivery is for printed books only. Course fees are paid online or by bKash, Nagad or Rocket.') }}</small>@endif
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span class="fb-copy">&copy; {{ num(now()->year) }} <strong>{{ $siteName }}</strong>. {{ __('All rights reserved.') }}</span>
            <span class="fb-dev">{{ __('Developed by') }} <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </div>
    </div>
</footer>

<div class="tn-float">
    @if (setting('phone'))<a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}" class="tn-float-call" aria-label="{{ __('Call us') }}">{!! icon('phone') !!}</a>@endif
    @if ($waLink)<a href="{{ $waLink }}" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp">{!! icon('whatsapp') !!}</a>@endif
</div>

@include('site.grow.partials.wa-prompt')
@include('site.grow.partials.popup')

<div class="toast" data-toast role="status" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js"></script>
<script src="{{ asset('assets/site/pwa.js') }}?v={{ filemtime(public_path('assets/site/pwa.js')) }}" defer></script>
<script src="{{ asset('assets/site/site.js') }}?v={{ filemtime(public_path('assets/site/site.js')) }}"></script>
<script src="{{ asset('assets/site/app.js') }}?v={{ filemtime(public_path('assets/site/app.js')) }}" defer></script>
{{-- Module Alpine components register on alpine:init, so they must load before Alpine itself. --}}
@stack('alpine')
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
@stack('scripts')
</body>
</html>
