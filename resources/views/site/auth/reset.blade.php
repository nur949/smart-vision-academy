@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Choose a new password'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="auth-page auth-split">
    <div class="auth-card">
        <h1>{{ __('Choose a new password') }}</h1>
        @include('site.partials.errors')
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" class="input" id="email" name="email" value="{{ old('email', $email) }}" required></div>
            <div class="field"><label for="password">{{ __('New password') }}</label><input type="password" class="input" id="password" name="password" required autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">{{ __('Confirm password') }}</label><input type="password" class="input" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"></div>
            <button class="btn btn-primary btn-block btn-lg">{{ __('Save password') }}</button>
        </form>
    </div>
    @include('site.partials.auth-art')
</section>
@endsection
