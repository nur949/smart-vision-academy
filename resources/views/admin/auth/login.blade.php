<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Sign in') | {{ setting('site_name', 'Smart Vision Academy') }} Admin</title>
    @if (icon_url())
        <link rel="icon" type="image/png" href="{{ icon_url() }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0/dist/css/tabler.min.css">
    <link rel="stylesheet" href="{{ asset('assets/admin/admin.css') }}?v={{ filemtime(public_path('assets/admin/admin.css')) }}">
    <script nonce="{{ $cspNonce ?? '' }}">(function(){var p='system';try{p=localStorage.getItem('sva-admin-theme')||'system';}catch(e){}var d=p==='dark'||(p==='system'&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches);document.documentElement.setAttribute('data-bs-theme',d?'dark':'light');})();</script>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side">
        <div class="d-flex align-items-center gap-2">
            @if (logo_url())
                <img src="{{ media(setting('logo_light')) ?: logo_url() }}" alt="{{ setting('site_name') }}" style="height:46px;width:auto">
            @else
                <span style="width:44px;height:44px;border-radius:12px;background:#fff;color:#0f2a44;font-weight:800;display:inline-flex;align-items:center;justify-content:center">SVA</span>
                <span class="fw-semibold fs-3">{{ setting('site_name', 'Smart Vision Academy') }}</span>
            @endif
        </div>
        <div>
            <h1>Institution, coaching and publications. One control room.</h1>
            <p class="opacity-75 mt-3" style="max-width:420px">Verify payments, run exams, publish results, ship books and keep every action on record.</p>
        </div>
        <div class="small opacity-50">Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener" class="text-white">Fara IT Fusion Ltd.</a></div>
    </div>
    <div class="auth-form">
        <div class="inner">
            @section('form')
                <h2 class="mb-1">Staff sign in</h2>
                <p class="text-secondary mb-4">Use your staff email or mobile number.</p>
                @include('admin.partials.alerts')
                <form method="POST" action="{{ route('admin.login.submit') }}" autocomplete="off">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="email">Email or mobile</label>
                        <input type="text" class="form-control" id="email" name="email" value="{{ old('email') }}" required autofocus>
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
                    <div class="text-center mt-3"><a href="{{ route('password.request') }}" class="small text-secondary">Forgot password?</a></div>
                </form>
            @show
        </div>
    </div>
</div>
</body>
</html>
