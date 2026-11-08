@extends('layouts.student')
@section('title', __('Settings'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-account.css') }}?v={{ filemtime(public_path('assets/site/mod-account.css')) }}">@endpush

@php $pwErrors = $errors->getBag('password'); @endphp

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ __('Password, notices, language, reading and devices') }}</small>
        <h1>{{ __('Settings') }}</h1>
    </div>
</div>

<div class="ac-grid">
    <nav class="ac-toc" aria-label="{{ __('Settings sections') }}">
        <a href="#set-account">{!! icon('user') !!} {{ __('Account') }}</a>
        <a href="#set-password">{!! icon('key') !!} {{ __('Password') }}</a>
        <a href="#set-notices">{!! icon('bell') !!} {{ __('Notifications') }}</a>
        <a href="#set-language">{!! icon('globe') !!} {{ __('Language') }}</a>
        <a href="#set-reading">{!! icon('book-open') !!} {{ __('Reading') }}</a>
        @if ($devices->isNotEmpty())<a href="#set-devices">{!! icon('smartphone') !!} {{ __('Devices') }}</a>@endif
    </nav>

    <div class="ac-sections">
        <section class="lc-block" id="set-account">
            <div class="lc-block-head"><h2>{{ __('Account') }}</h2><a href="{{ route('student.profile') }}" class="tbtn tbtn-ghostdark">{!! icon('edit') !!} {{ __('Edit profile') }}</a></div>
            <dl class="ac-facts">
                <div><dt>{{ __('Full name') }}</dt><dd>{{ $user->name }}</dd></div>
                <div><dt>{{ __('Mobile (login)') }}</dt><dd>{{ $user->phone ?: '-' }}</dd></div>
                <div><dt>{{ __('Email') }}</dt><dd>{{ $user->email ?: __('Not added') }}</dd></div>
            </dl>
            <p class="ac-note">{{ __('Change your name, email and photo on the profile page. To change your mobile number, contact support.') }}</p>
        </section>

        <section class="lc-block" id="set-password">
            <div class="lc-block-head"><h2>{{ __('Change password') }}</h2></div>
            @if ($pwErrors->any())
                <div class="alert alert-error" role="alert"><strong>{{ __('Please check the form.') }}</strong><ul>@foreach ($pwErrors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif
            <form method="POST" action="{{ route('student.settings.password') }}" class="ac-form">
                @csrf @method('PUT')
                <div class="field">
                    <label for="current_password">{{ __('Current password') }}</label>
                    <input type="password" class="input {{ $pwErrors->has('current_password') ? 'is-invalid' : '' }}" id="current_password" name="current_password" autocomplete="current-password" required>
                </div>
                <div class="ac-form-row">
                    <div class="field">
                        <label for="password">{{ __('New password') }}</label>
                        <input type="password" class="input {{ $pwErrors->has('password') ? 'is-invalid' : '' }}" id="password" name="password" autocomplete="new-password" minlength="8" required aria-describedby="pw-hint">
                    </div>
                    <div class="field">
                        <label for="password_confirmation">{{ __('Confirm new password') }}</label>
                        <input type="password" class="input" id="password_confirmation" name="password_confirmation" autocomplete="new-password" minlength="8" required>
                    </div>
                </div>
                <p class="hint" id="pw-hint">{{ __('At least 8 characters with letters and numbers. Other devices are signed out after the change.') }}</p>
                <button class="tbtn tbtn-red">{!! icon('check') !!} {{ __('Change password') }}</button>
            </form>
        </section>

        <section class="lc-block" id="set-notices">
            <div class="lc-block-head"><h2>{{ __('Notifications') }}</h2><a href="{{ route('student.notifications') }}" class="ac-link">{{ __('See all notifications') }} {!! icon('arrow-right') !!}</a></div>
            @if (Route::has('exampro.daily.alerts'))
                <div class="ac-row">
                    <div>
                        <strong>{{ __('Daily MCQ reminder') }}</strong>
                        <small>{{ $user->daily_mcq_alerts ? __('You get a notice every morning when the set is ready.') : __('Get a notice every morning when the set is ready.') }}</small>
                    </div>
                    <form method="POST" action="{{ route('exampro.daily.alerts') }}">@csrf
                        <input type="hidden" name="on" value="{{ $user->daily_mcq_alerts ? 0 : 1 }}">
                        <button class="ac-switch {{ $user->daily_mcq_alerts ? 'is-on' : '' }}" role="switch" aria-checked="{{ $user->daily_mcq_alerts ? 'true' : 'false' }}" aria-label="{{ __('Daily MCQ reminder') }}"><span class="ac-switch-track" aria-hidden="true"></span><span>{{ $user->daily_mcq_alerts ? __('On') : __('Off') }}</span></button>
                    </form>
                </div>
            @endif
            <div class="ac-row">
                <div>
                    <strong>{{ __('Phone and browser notifications') }}</strong>
                    <small>{{ __('Class, exam and result alerts on this device. Your browser asks for permission once.') }}</small>
                </div>
                <button type="button" class="rp-row ac-push" data-push-toggle hidden>{!! icon('bell') !!} <span data-push-label>{{ __('Turn on notifications') }}</span></button>
            </div>
        </section>

        <section class="lc-block" id="set-language">
            <div class="lc-block-head"><h2>{{ __('Language') }}</h2></div>
            <div class="ac-choice" role="group" aria-label="{{ __('Language') }}">
                <a href="{{ route('locale', 'bn') }}" class="{{ is_bn() ? 'is-on' : '' }}" @if (is_bn()) aria-current="true" @endif lang="bn">বাংলা</a>
                <a href="{{ route('locale', 'en') }}" class="{{ is_bn() ? '' : 'is-on' }}" @unless (is_bn()) aria-current="true" @endunless lang="en">English</a>
            </div>
            <p class="ac-note">{{ __('Saved to your account, so the site opens in this language on every device.') }}</p>
        </section>

        <section class="lc-block" id="set-reading">
            <div class="lc-block-head"><h2>{{ __('Reading') }}</h2></div>
            <div class="ac-reading">@include('site.partials.reading-prefs')</div>
            <p class="ac-note">{{ __('Text size and light mode are saved on this device only.') }}</p>
        </section>

        @if ($devices->isNotEmpty())
            <section class="lc-block" id="set-devices">
                <div class="lc-block-head"><h2>{{ __('Logged-in devices') }}</h2>
                    @if ($devices->count() > 1)
                        <form method="POST" action="{{ route('student.profile.devices.logout') }}">@csrf<button class="tbtn tbtn-ghostdark">{!! icon('log-out') !!} {{ __('Log out other devices') }}</button></form>
                    @endif
                </div>
                <p class="ac-note">{{ __('Your account can stay logged in on :n devices at a time. Logging in on a new one signs out the oldest.', ['n' => num((int) setting('max_devices', 2))]) }}</p>
                <ul class="ac-devices">
                    @foreach ($devices as $d)
                        <li>
                            <span class="ac-dev-ico">{!! icon(str_contains($d->label, 'Android') || str_contains($d->label, 'iPhone') ? 'smartphone' : 'monitor') !!}</span>
                            <span class="ac-dev-text"><strong>{{ $d->label }}</strong>@if ($d->id === $currentSession) <span class="ac-this">{{ __('This device') }}</span>@endif<small>{{ $d->ip }} · {{ __('last active :time', ['time' => local_date($d->at, 'd M Y, h:i A')]) }}</small></span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section class="lc-block ac-biz">
            <div>
                <h2>{{ __('Open a business account') }}</h2>
                <p class="ac-note">{{ __('Post jobs as an employer, or sell your courses and exams as a teacher or coaching centre.') }}</p>
            </div>
            <a href="{{ route('business.apply') }}" class="tbtn tbtn-ghostdark">{!! icon('briefcase') !!} {{ __('See partner options') }}</a>
        </section>
    </div>
</div>
@endsection
