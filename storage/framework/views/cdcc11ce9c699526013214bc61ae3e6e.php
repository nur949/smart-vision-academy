<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo $__env->yieldContent('title', 'Dashboard'); ?> | <?php echo e(setting('site_name', config('app.name'))); ?> Admin</title>
    <?php if(icon_url()): ?>
        <link rel="icon" type="image/png" href="<?php echo e(icon_url()); ?>">
    <?php else: ?>
        <link rel="icon" type="image/svg+xml" href="<?php echo e(asset('favicon.svg')); ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Hind+Siliguri:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">
    <link rel="stylesheet" href="<?php echo e(asset('assets/admin/admin.css')); ?>?v=<?php echo e(filemtime(public_path('assets/admin/admin.css'))); ?>">
    <script nonce="<?php echo e($cspNonce ?? ''); ?>">
        (function () {
            var pref = 'system';
            try { pref = localStorage.getItem('sva-admin-theme') || 'system'; } catch (e) {}
            var dark = pref === 'dark' || (pref === 'system' && window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-bs-theme', dark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme-pref', pref);
        })();
    </script>
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body>
<?php $me = auth()->user(); ?>
<div class="adm">
    <aside class="adm-side" id="adm-side" aria-label="Admin menu">
        <div class="adm-brand">
            <a href="<?php echo e(route('admin.dashboard')); ?>">
                <?php if(logo_url()): ?>
                    <img src="<?php echo e(logo_url()); ?>" alt="<?php echo e(setting('site_name')); ?>" class="brand-logo-full logo-on-light">
                    <img src="<?php echo e(media(setting('logo_light')) ?: logo_url()); ?>" alt="" aria-hidden="true" class="brand-logo-full logo-on-dark">
                <?php else: ?>
                    <span class="brand-mark"><span></span></span>
                    <span class="txt"><strong><?php echo e(setting('site_short_name', 'Smart Vision')); ?></strong><small>Admin panel</small></span>
                <?php endif; ?>
            </a>
            <button type="button" class="adm-icon-btn adm-close" data-side-close aria-label="Close menu"><?php echo icon('x'); ?></button>
        </div>
        <nav class="adm-nav">
            <a class="adm-link <?php echo e(request()->routeIs('admin.dashboard') ? 'active' : ''); ?>" href="<?php echo e(route('admin.dashboard')); ?>"><?php echo icon('home'); ?><span>Dashboard</span></a>
            <?php $__currentLoopData = config('admin.menu'); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $section => $items): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php
                    $visible = collect($items)->filter(function ($it) use ($me) {
                        $perm = is_array($it) ? $it[3] : config("admin.resources.$it.perm");
                        return $me->hasPermission($perm);
                    });
                ?>
                <?php if($visible->isNotEmpty()): ?>
                    <div class="adm-sec"><?php echo e($section); ?></div>
                    <?php $__currentLoopData = $visible; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $it): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php if(is_array($it)): ?>
                            <?php $base = str_ends_with($it[1], '.index') ? \Illuminate\Support\Str::beforeLast($it[1], '.') : $it[1]; ?>
                            <a class="adm-link <?php echo e(request()->routeIs($it[1]) || request()->routeIs($base.'.*') ? 'active' : ''); ?>" href="<?php echo e(route($it[1])); ?>"><?php echo icon($it[2]); ?><span><?php echo e($it[0]); ?></span><?php if(! empty($navBadges[$it[1]])): ?><b class="adm-badge"><?php echo e($navBadges[$it[1]]); ?></b><?php endif; ?></a>
                        <?php else: ?>
                            <?php $r = config("admin.resources.$it"); ?>
                            <a class="adm-link <?php echo e(request()->route('resource') === $it ? 'active' : ''); ?>" href="<?php echo e(route('admin.resource.index', $it)); ?>"><?php echo icon($r['icon']); ?><span><?php echo e($r['title']); ?></span><?php if(! empty($navBadges[$it])): ?><b class="adm-badge"><?php echo e($navBadges[$it]); ?></b><?php endif; ?></a>
                        <?php endif; ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </nav>
        <a class="adm-site-link" href="<?php echo e(route('home')); ?>" target="_blank" rel="noopener"><?php echo icon('arrow-up-right'); ?> View website</a>
    </aside>
    <div class="adm-backdrop" data-side-close></div>

    <div class="adm-main">
        <header class="adm-top d-print-none">
            <button type="button" class="adm-icon-btn adm-burger" data-side-open aria-label="Open menu"><?php echo icon('menu'); ?></button>
            <form action="<?php echo e(route('admin.search')); ?>" class="adm-search" role="search">
                <?php echo icon('search'); ?>

                <input type="search" name="q" value="<?php echo e(request()->routeIs('admin.search') ? request('q') : ''); ?>" placeholder="Search students, enrollment or order ID" aria-label="Search">
            </form>
            <div class="adm-top-right">
                <a href="<?php echo e(route('home')); ?>" target="_blank" rel="noopener" class="adm-icon-btn adm-hide-sm" title="View website"><?php echo icon('globe'); ?></a>
                <div class="dropdown">
                    <a href="#" class="adm-user" data-bs-toggle="dropdown" aria-label="Open user menu">
                        <?php if($me->avatar): ?>
                            <span class="av" style="background-image:url(<?php echo e(media($me->avatar)); ?>)"></span>
                        <?php else: ?>
                            <span class="av"><?php echo e(initials($me->name)); ?></span>
                        <?php endif; ?>
                        <span class="nm"><strong><?php echo e($me->name); ?></strong><small><?php echo e($me->roleLabel()); ?></small></span>
                        <?php echo icon('chevron-down', 'icon nm'); ?>

                    </a>
                    <div class="dropdown-menu dropdown-menu-end">
                        <span class="dropdown-header"><?php echo e($me->email); ?></span>
                        <a href="<?php echo e(route('admin.profile')); ?>" class="dropdown-item"><?php echo icon('user'); ?> My profile and security</a>
                        <a href="<?php echo e(route('home')); ?>" target="_blank" rel="noopener" class="dropdown-item"><?php echo icon('globe'); ?> View website</a>
                        <div class="dropdown-divider"></div>
                        <div class="theme-pick" role="group" aria-label="Theme">
                            <span class="lbl">Theme</span>
                            <div class="seg">
                                <button type="button" data-theme-set="light"><?php echo icon('sun'); ?><span>Light</span></button>
                                <button type="button" data-theme-set="dark"><?php echo icon('moon'); ?><span>Dark</span></button>
                                <button type="button" data-theme-set="system"><?php echo icon('monitor'); ?><span>System</span></button>
                            </div>
                        </div>
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="<?php echo e(route('admin.logout')); ?>"><?php echo csrf_field(); ?>
                            <button class="dropdown-item text-danger"><?php echo icon('log-out'); ?> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="adm-head d-print-none">
            <div class="adm-head-text">
                <div class="adm-pretitle"><?php echo $__env->yieldContent('pretitle', 'Admin panel'); ?></div>
                <h1 class="adm-title"><?php echo $__env->yieldContent('title', 'Dashboard'); ?></h1>
            </div>
            <div class="btn-list adm-actions"><?php echo $__env->yieldContent('actions'); ?></div>
        </div>

        <main class="adm-body">
            <?php echo $__env->make('admin.partials.alerts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <footer class="adm-foot d-print-none">
            <span>&copy; <?php echo e(now()->year); ?> <?php echo e(setting('site_name')); ?></span>
            <span>Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a></span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/js/tabler.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>
<script nonce="<?php echo e($cspNonce ?? ''); ?>">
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
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\Fara IT\SMART VISION ACADEMY\resources\views/layouts/admin.blade.php ENDPATH**/ ?>