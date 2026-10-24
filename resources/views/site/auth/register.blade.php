@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Create account'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>{{ __('Create your account') }}</h1>
        <p class="sub">{{ __('One account for courses, tests and book orders. Works on the app too.') }}</p>
        @include('site.partials.errors')
        <form method="POST" action="{{ route('register.submit') }}">
            @csrf
            <div class="field"><label for="name">{{ __('Full name') }} <span class="req">*</span></label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
            <div class="field"><label for="phone">{{ __('Mobile number') }} <span class="req">*</span></label><input class="input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint">{{ __('You will log in with this number.') }}</div></div>
            <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" class="input" id="email" name="email" value="{{ old('email') }}" autocomplete="email"><div class="hint">{{ __('Recommended. Needed to reset a forgotten password.') }}</div></div>
            <div class="form-row">
                <div class="field"><label for="password">{{ __('Password') }} <span class="req">*</span></label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">{{ __('Confirm') }} <span class="req">*</span></label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            </div>
            <div class="hint" style="margin-top:-.6rem;margin-bottom:1rem">{{ __('At least 8 characters with letters and numbers.') }}</div>
            <label class="check mb-3"><input type="checkbox" name="agree" value="1" required @checked(old('agree'))> <span>{!! __('I agree to the :terms and :privacy.', ['terms' => '<a href="'.e(route('page', 'terms')).'" target="_blank">'.e(__('terms')).'</a>', 'privacy' => '<a href="'.e(route('page', 'privacy-policy')).'" target="_blank">'.e(__('privacy policy')).'</a>']) !!}</span></label>
            <button class="btn btn-accent btn-block btn-lg">{{ __('Create account') }}</button>
        </form>
        <p class="auth-alt">{{ __('Already registered?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a></p>
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
