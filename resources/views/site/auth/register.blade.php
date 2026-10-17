@extends('layouts.site')
@section('title', 'Create account')
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="sub">One account for courses, tests and book orders. Works on the app too.</p>
        @include('site.partials.errors')
        <form method="POST" action="{{ route('register.submit') }}">
            @csrf
            <div class="field"><label for="name">Full name <span class="req">*</span></label><input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name"></div>
            <div class="field"><label for="phone">Mobile number <span class="req">*</span></label><input class="input" id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint">You will log in with this number.</div></div>
            <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="{{ old('email') }}" autocomplete="email"><div class="hint">Recommended. Needed to reset a forgotten password.</div></div>
            <div class="form-row">
                <div class="field"><label for="password">Password <span class="req">*</span></label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
                <div class="field"><label for="password_confirmation">Confirm <span class="req">*</span></label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            </div>
            <div class="hint" style="margin-top:-.6rem;margin-bottom:1rem">At least 8 characters with letters and numbers.</div>
            <label class="check mb-3"><input type="checkbox" name="agree" value="1" required @checked(old('agree'))> <span>I agree to the <a href="{{ route('page', 'terms') }}" target="_blank">terms</a> and <a href="{{ route('page', 'privacy-policy') }}" target="_blank">privacy policy</a>.</span></label>
            <button class="btn btn-accent btn-block btn-lg">Create account</button>
        </form>
        <p class="auth-alt">Already registered? <a href="{{ route('login') }}">Log in</a></p>
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
