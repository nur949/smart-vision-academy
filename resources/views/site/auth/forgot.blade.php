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
        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <div class="field"><label for="email">Email</label><input type="email" class="input" id="email" name="email" value="{{ old('email') }}" required autofocus></div>
            <button class="btn btn-primary btn-block btn-lg">Send reset link</button>
        </form>
        <p class="auth-alt">No email on your account? Call {{ setting('phone', 'our support team') }} with your registered mobile number.</p>
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
