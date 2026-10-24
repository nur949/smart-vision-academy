@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Reset password'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>{{ __('Forgot your password?') }}</h1>
        <p class="sub">{{ __('Enter the email on your account and we will send a reset link.') }}</p>
        @include('site.partials.errors')
        @if (session('status'))<div class="alert alert-ok">{{ session('status') }}</div>@endif
        @if (($pwreset['step'] ?? null) === 'reset')
            @if (session('otp_dev'))<div class="alert alert-info">{{ __('Staging code') }}: <strong>{{ session('otp_dev') }}</strong></div>@endif
            <form method="POST" action="{{ route('password.phone.reset') }}">
                @csrf
                <div class="field"><label for="code">{{ __('6-digit code') }}</label><input class="input" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="••••••"></div>
                <div class="field"><label for="password">{{ __('New password') }}</label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">{{ __('Confirm new password') }}</label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
                <button class="btn btn-primary btn-block btn-lg">{{ __('Set new password') }}</button>
            </form>
            <p class="auth-alt"><a href="{{ route('password.request') }}">{{ __('Start over') }}</a></p>
        @else
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" class="input" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
                <button class="btn btn-primary btn-block btn-lg">{{ __('Send reset link') }}</button>
            </form>
            <div class="auth-or"><span>{{ __('or') }}</span></div>
            <form method="POST" action="{{ route('password.phone') }}">
                @csrf
                <div class="field"><label for="phone">{{ __('Mobile number') }}</label><input class="input" id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" placeholder="01XXXXXXXXX" required></div>
                <button class="btn btn-ghost btn-block">{{ __('Reset with mobile code') }}</button>
            </form>
        @endif
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
