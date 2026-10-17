@extends('layouts.site')
@section('title', 'Reset password')
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>Forgot your password?</h1>
        <p class="sub">Enter the email on your account and we will send a reset link.</p>
        @include('site.partials.errors')
        @if (session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
        @if (($pwreset['step'] ?? null) === 'reset')
            @if (session('otp_dev'))<div class="alert alert-info">Staging code: <strong>{{ session('otp_dev') }}</strong></div>@endif
            <form method="POST" action="{{ route('password.phone.reset') }}">
                @csrf
                <div class="field"><label for="code">6-digit code</label><input class="input" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="••••••"></div>
                <div class="field"><label for="password">New password</label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">Confirm new password</label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
                <button class="btn btn-primary btn-block btn-lg">Set new password</button>
            </form>
            <p class="auth-alt"><a href="{{ route('password.request') }}">Start over</a></p>
        @else
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
                <button class="btn btn-primary btn-block btn-lg">Send reset link</button>
            </form>
            <div class="auth-or"><span>or</span></div>
            <form method="POST" action="{{ route('password.phone') }}">
                @csrf
                <div class="field"><label for="phone">Mobile number</label><input class="input" id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" placeholder="01XXXXXXXXX" required></div>
                <button class="btn btn-ghost btn-block">Reset with mobile code</button>
            </form>
        @endif
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
