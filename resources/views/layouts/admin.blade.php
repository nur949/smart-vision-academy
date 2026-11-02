<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') | {{ setting('site_name', config('app.name')) }} Admin</title>
    @if (icon_url())
        <link rel="icon" type="image/png" href="{{ icon_url() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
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
<body>
@php $me = auth()->user(); @endphp
<div class="adm">
    <aside class="adm-side" id="adm-side" aria-label="Admin menu">
        <div class="adm-brand">
            <a href="{{ route('admin.dashboard') }}">
                @if (logo_url())
                    <img src="{{ logo_url() }}" alt="{{ setting('site_name') }}" class="brand-logo-full logo-on-light">
                    <img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="" aria-hidden="true" class="brand-logo-full logo-on-dark">
                @else
                    <span class="brand-mark"><span></span></span>
                    <span class="txt"><strong>{{ setting('site_short_name', 'Smart Vision') }}</strong><small>Admin panel</small></span>
                @endif
            </a>
            <button type="button" class="adm-icon-btn adm-close" data-side-close aria-label="Close menu">{!! icon('x') !!}</button>
        </div>
        <nav class="adm-nav">
            <a class="adm-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">{!! icon('home') !!}<span>Dashboard</span></a>
            @if (in_array($me->role, ['instructor', 'super_admin'], true) && Route::has('teach.dashboard'))
                <a class="adm-link" href="{{ route('teach.dashboard') }}">{!! icon('graduation') !!}<span>Teacher panel</span></a>
            @endif
            @foreach (config('admin.menu') as $section => $items)
                @php
                    $visible = collect($items)->filter(function ($it) use ($me) {
                        $perm = is_array($it) ? $it[3] : config("admin.resources.$it.perm");
                        return $me->hasPermission($perm);
                    });
                @endphp
                @if ($visible->isNotEmpty())
                    <div class="adm-sec">{{ $section }}</div>
                    @foreach ($visible as $it)
                        @if (is_array($it))
                            @php $base = str_ends_with($it[1], '.index') ? \Illuminate\Support\Str::beforeLast($it[1], '.') : $it[1]; @endphp
                            <a class="adm-link {{ request()->routeIs($it[1]) || request()->routeIs($base.'.*') ? 'active' : '' }}" href="{{ route($it[1]) }}">{!! icon($it[2]) !!}<span>{{ $it[0] }}</span>@if (! empty($navBadges[$it[1]]))<b class="adm-badge">{{ $navBadges[$it[1]] }}</b>@endif</a>
                        @else
                            @php $r = config("admin.resources.$it"); @endphp
                            <a class="adm-link {{ request()->route('resource') === $it ? 'active' : '' }}" href="{{ route('admin.resource.index', $it) }}">{!! icon($r['icon']) !!}<span>{{ $r['title'] }}</span>@if (! empty($navBadges[$it]))<b class="adm-badge">{{ $navBadges[$it] }}</b>@endif</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </nav>
        <a class="adm-site-link" href="{{ route('home') }}" target="_blank" rel="noopener">{!! icon('arrow-up-right') !!} View website</a>
    </aside>
    <div class="adm-backdrop" data-side-close></div>

    <div class="adm-main">
        <header class="adm-top d-print-none">
            <button type="button" class="adm-icon-btn adm-burger" data-side-open aria-label="Open menu">{!! icon('menu') !!}</button>
            <form action="{{ route('admin.search') }}" class="adm-search" role="search">
                {!! icon('search') !!}
                <input type="search" name="q" value="{{ request()->routeIs('admin.search') ? request('q') : '' }}" placeholder="Search students, enrollment or order ID" aria-label="Search">
            </form>
            <div class="adm-top-right">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="adm-icon-btn adm-hide-sm" title="View website">{!! icon('globe') !!}</a>
                <div class="dropdown">
                    <a href="#" class="adm-user" data-bs-toggle="dropdown" aria-label="Open user menu">
                        @if ($me->avatar)
                            <span class="av" style="background-image:url({{ media($me->avatar) }})"></span>
                        @else
                            <span class="av">{{ initials($me->name) }}</span>
                        @endif
                        <span class="nm"><strong>{{ $me->name }}</strong><small>{{ $me->roleLabel() }}</small></span>
                        {!! icon('chevron-down', 'icon nm') !!}
                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <span class="dropdown-header">{{ $me->email }}</span>
                        <a href="{{ route('admin.profile') }}" class="dropdown-item">{!! icon('user') !!} My profile and security</a>
                        @if (in_array($me->role, ['instructor', 'super_admin'], true) && Route::has('teach.dashboard'))<a href="{{ route('teach.dashboard') }}" class="dropdown-item">{!! icon('graduation') !!} Teacher panel</a>@endif
                        <a href="{{ route('home') }}" target="_blank" rel="noopener" class="dropdown-item">{!! icon('globe') !!} View website</a>
                        <div class="dropdown-divider"></div>
                        <div class="theme-pick" role="group" aria-label="Theme">
                            <span class="lbl">Theme</span>
                            <div class="seg">
                                <button type="button" data-theme-set="light">{!! icon('sun') !!}<span>Light</span></button>
                                <button type="button" data-theme-set="dark">{!! icon('moon') !!}<span>Dark</span></button>
                                <button type="button" data-theme-set="system">{!! icon('monitor') !!}<span>System</span></button>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('admin.logout') }}">@csrf
                            <button class="dropdown-item text-danger">{!! icon('log-out') !!} Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="adm-head d-print-none">
            <div class="adm-head-text">
                <div class="adm-pretitle">@yield('pretitle', 'Admin panel')</div>
                <h1 class="adm-title">@yield('title', 'Dashboard')</h1>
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
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    document.querySelectorAll('[data-richtext]').forEach(function (holder) {
        const input = document.getElementById(holder.dataset.richtext);
        const quill = new Quill(holder, {
            theme: 'snow',
            modules: { toolbar: [[{ header: [2, 3, 4, false] }], ['bold', 'italic', 'underline'], [{ list: 'ordered' }, { list: 'bullet' }], ['link', 'blockquote'], ['clean']] }
        });
        quill.root.innerHTML = input.value;
        quill.on('text-change', function () { input.value = quill.root.innerHTML === '<p><br></p>' ? '' : quill.root.innerHTML; });
    });

    document.querySelectorAll('[data-toggle-url]').forEach(function (el) {
        el.addEventListener('change', function () {
            fetch(el.dataset.toggleUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ field: el.dataset.field }) })
                .then(r => r.ok ? r.json() : Promise.reject())
                .then(d => { el.checked = d.value; })
                .catch(() => { el.checked = !el.checked; alert('Could not save. Please refresh and try again.'); });
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (f) {
        f.addEventListener('submit', function (e) { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });

    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            const img = document.getElementById(input.dataset.preview);
            if (img && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.classList.remove('d-none'); }
        });
    });

    document.querySelectorAll('[data-slug-source]').forEach(function (slug) {
        const src = document.querySelector('[name="' + slug.dataset.slugSource + '"]');
        if (!src) return;
        let touched = slug.value !== '';
        slug.addEventListener('input', () => touched = true);
        src.addEventListener('input', function () {
            if (touched) return;
            slug.value = src.value.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-');
        });
    });

    document.querySelectorAll('[data-kv]').forEach(function (wrap) {
        const name = wrap.dataset.kv;
        wrap.addEventListener('click', function (e) {
            if (e.target.closest('[data-kv-remove]')) { e.target.closest('.kv-row').remove(); }
            if (e.target.closest('[data-kv-add]')) {
                const row = document.createElement('div');
                row.className = 'kv-row';
                row.innerHTML = '<input class="form-control" name="' + name + '_keys[]"><input class="form-control" name="' + name + '_values[]"><button type="button" class="btn btn-outline-danger btn-icon" data-kv-remove aria-label="Remove">&times;</button>';
                row.children[0].placeholder = wrap.dataset.kvKey || 'Label';
                row.children[1].placeholder = wrap.dataset.kvValue || 'Value';
                wrap.querySelector('[data-kv-rows]').appendChild(row);
            }
        });
    });

    document.querySelectorAll('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
    document.querySelectorAll('[data-print]').forEach(el => el.addEventListener('click', () => window.print()));

    // Theme: light, dark or follow the device. Saved in this browser only.
    (function () {
        const root = document.documentElement, mq = window.matchMedia('(prefers-color-scheme: dark)');
        const apply = function (pref) {
            const dark = pref === 'dark' || (pref === 'system' && mq.matches);
            root.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            root.setAttribute('data-theme-pref', pref);
            document.querySelectorAll('[data-theme-set]').forEach(b => b.classList.toggle('active', b.dataset.themeSet === pref));
        };
        let pref = root.getAttribute('data-theme-pref') || 'system';
        apply(pref);
        document.querySelectorAll('[data-theme-set]').forEach(b => b.addEventListener('click', function (e) {
            e.preventDefault(); e.stopPropagation();
            pref = b.dataset.themeSet;
            try { localStorage.setItem('sva-admin-theme', pref); } catch (err) {}
            apply(pref);
        }));
        mq.addEventListener && mq.addEventListener('change', () => { if (pref === 'system') apply('system'); });
    })();

    // Mobile sidebar drawer.
    const side = document.getElementById('adm-side');
    document.querySelectorAll('[data-side-open]').forEach(b => b.addEventListener('click', () => document.body.classList.add('side-open')));
    document.querySelectorAll('[data-side-close]').forEach(b => b.addEventListener('click', () => document.body.classList.remove('side-open')));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.body.classList.remove('side-open'); });
    const act = side && side.querySelector('.adm-link.active');
    if (act) { const nav = side.querySelector('.adm-nav'); nav.scrollTop = act.offsetTop - nav.clientHeight / 2; }

    // Wide tables scroll inside their card on small screens.
    document.querySelectorAll('.adm-body table.table').forEach(function (t) {
        if (t.closest('.table-responsive')) return;
        const w = document.createElement('div'); w.className = 'table-responsive'; t.parentNode.insertBefore(w, t); w.appendChild(t);
    });

    // Select-all checkboxes for bulk actions.
    document.querySelectorAll('[data-check-all]').forEach(function (all) {
        all.addEventListener('change', function () {
            document.querySelectorAll('input[name="' + all.dataset.checkAll + '"]').forEach(c => c.checked = all.checked);
        });
    });

    // Show or hide blocks based on a select value: data-show-when="field=value1,value2".
    document.querySelectorAll('[data-show-when]').forEach(function (block) {
        const [field, vals] = block.dataset.showWhen.split('=');
        const inputs = document.querySelectorAll('[name="' + field + '"]');
        if (!inputs.length) return;
        const allowed = vals.split(',');
        const value = () => { const c = Array.from(inputs).find(i => i.type !== 'radio' || i.checked); return c ? c.value : ''; };
        const sync = () => block.classList.toggle('d-none', !allowed.includes(value()));
        inputs.forEach(i => i.addEventListener('change', sync));
        sync();
    });
    // Radio buttons styled as filter chips: keep the active chip in sync.
    document.querySelectorAll('.filter-chips label.btn input[type=radio]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('input[name="' + r.name + '"]').forEach(x => x.closest('label').classList.toggle('active', x.checked));
        });
    });
</script>
@stack('scripts')
</body>
</html>
