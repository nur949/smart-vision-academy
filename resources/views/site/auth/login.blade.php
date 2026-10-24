@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Sign in or create an account'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="ta">
    <div class="container ta-grid">
        <div class="ta-welcome">
            <h1>{{ __('Welcome to :site', ['site' => __(setting('site_name', 'Smart Vision Academy'))]) }}</h1>
            <p>{{ __('One account for classes, MCQ practice, exams, results and book orders.') }}</p>
            <ul>
                <li>{!! icon('play-circle') !!} {{ __('Live and recorded classes with lecture sheets') }}</li>
                <li>{!! icon('pen') !!} {{ __('Free MCQ practice with explanations') }}</li>
                <li>{!! icon('trophy') !!} {{ __('Model tests with a leaderboard') }}</li>
                <li>{!! icon('cart') !!} {{ __('Books delivered across Bangladesh') }}</li>
            </ul>
            <div class="ta-art" aria-hidden="true">
                @if (setting('hero_image'))<img src="{{ media(setting('hero_image')) }}" alt="" width="420" height="320" loading="lazy">@endif
                <span class="ta-chip">{!! icon('shield-check') !!} {{ __('Secure sign in') }}</span>
            </div>
        </div>

        <div class="ta-card">
            @include('site.partials.errors')
            @if (session('status'))<div class="alert alert-info">{{ session('status') }}</div>@endif

            @if ($step === 'identify')
                <h2>{{ __('Sign in or create an account') }}</h2>
                <form method="POST" action="{{ route('auth.identify') }}">
                    @csrf
                    <label for="identifier">{{ __('Email or phone number') }} <span class="req">*</span></label>
                    <input class="input ta-input" id="identifier" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username" placeholder="01XXXXXXXXX">
                    <button class="tbtn tbtn-green ta-btn">{{ __('Continue') }} {!! icon('arrow-right') !!}</button>
                </form>
                <p class="ta-note">{{ __('By continuing you agree to our') }} <a href="{{ route('page', 'terms') }}">{{ __('Terms and conditions') }}</a> {{ __('and') }} <a href="{{ route('page', 'privacy-policy') }}">{{ __('Privacy policy') }}</a>.</p>
            @else
                <div class="ta-who">
                    <span class="ic">{!! icon($state['type'] === 'email' ? 'mail' : 'phone') !!}</span>
                    <span><small>{{ $state['exists'] ? __('Signing in as') : __('Creating an account for') }}</small><strong>{{ $state['value'] }}</strong></span>
                    <a href="{{ route('auth.restart') }}">{{ __('Change') }}</a>
                </div>

                @if ($step === 'otp')
                    <h2>{{ __('Enter the code') }}</h2>
                    <p class="ta-sub">{{ __('We sent a 6-digit code to your phone. It expires in :min minutes.', ['min' => num(5)]) }}</p>
                    @if (session('otp_dev'))<div class="alert alert-info">{{ __('Staging code') }}: <strong>{{ session('otp_dev') }}</strong></div>@endif
                    <form method="POST" action="{{ route('auth.otp') }}">
                        @csrf
                        <label for="code">{{ __('6-digit code') }}</label>
                        <input class="input ta-input ta-code" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="••••••">
                        <button class="tbtn tbtn-green ta-btn">{{ __('Verify and continue') }} {!! icon('arrow-right') !!}</button>
                    </form>
                    <form method="POST" action="{{ route('auth.otp.resend') }}" class="ta-resend">@csrf<button>{{ __('Send the code again') }}</button></form>
                @elseif ($step === 'password')
                    <h2>{{ __('Enter your password') }}</h2>
                    <form method="POST" action="{{ route('auth.password') }}">
                        @csrf
                        <label for="password">{{ __('Password') }}</label>
                        <input type="password" class="input ta-input" id="password" name="password" required autofocus autocomplete="current-password">
                        <div class="ta-row"><label class="check"><input type="checkbox" name="remember" value="1" checked> <span>{{ __('Keep me logged in') }}</span></label><a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a></div>
                        <button class="tbtn tbtn-green ta-btn">{{ __('Sign in') }} {!! icon('arrow-right') !!}</button>
                    </form>
                @else
                    <h2>{{ __('Create your account') }}</h2>
                    <p class="ta-sub">{{ __('Just a few details and you are in.') }}</p>
                    <form method="POST" action="{{ route('auth.complete') }}">
                        @csrf
                        <label for="name">{{ __('Your full name') }} <span class="req">*</span></label>
                        <input class="input ta-input" id="name" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                        @if ($state['type'] === 'email')
                            <label for="phone">{{ __('Mobile number') }} <span class="req">*</span></label>
                            <input class="input ta-input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX">
                        @endif
                        @if (empty($state['verified']))
                            <label for="password">{{ __('Password') }} <span class="req">*</span></label>
                            <input type="password" class="input ta-input" id="password" name="password" required autocomplete="new-password">
                            <label for="password_confirmation">{{ __('Confirm password') }} <span class="req">*</span></label>
                            <input type="password" class="input ta-input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                            <p class="ta-hint">{{ __('At least 8 characters with letters and numbers.') }}</p>
                        @endif
                        <button class="tbtn tbtn-green ta-btn">{{ __('Create account') }} {!! icon('arrow-right') !!}</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
