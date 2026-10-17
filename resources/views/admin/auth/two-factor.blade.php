@extends('admin.auth.login')
@section('title', 'Two-step verification')
@section('form')
    <h2 class="mb-1">Two-step verification</h2>
    <p class="text-secondary mb-4">Open your authenticator app and enter the 6-digit code for {{ setting('site_name', 'Smart Vision Academy') }}.</p>
    @include('admin.partials.alerts')
    <form method="POST" action="{{ route('admin.2fa.verify') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="code">Code</label>
            <input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control form-control-lg text-center font-monospace" id="code" name="code" required autofocus>
        </div>
        <button class="btn btn-primary w-100 justify-content-center">Verify</button>
    </form>
    <form method="POST" action="{{ route('admin.logout') }}" class="text-center mt-3">@csrf
        <button class="btn btn-link btn-sm text-secondary">Cancel and sign out</button>
    </form>
@endsection
