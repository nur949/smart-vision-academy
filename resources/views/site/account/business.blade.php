@extends('layouts.student')
@section('title', __('Open a business account'))
@section('description', __('Post jobs as an employer, or sell your courses and exams as a teacher or coaching centre on Smart Vision Academy.'))
@section('robots', 'index, follow')
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-account.css') }}?v={{ filemtime(public_path('assets/site/mod-account.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ __('For employers, teachers and coaching centres') }}</small>
        <h1>{{ __('Open a business account') }}</h1>
    </div>
    <div class="ld-head-actions"><a href="#apply" class="tbtn tbtn-red">{{ __('Send a request') }} {!! icon('arrow-right') !!}</a></div>
</div>

<p class="ac-lead">{{ __('Nurses, hospitals and teachers already use the Academy every day. A business account gives you your own tools on the same site, separate from your student login.') }}</p>

<div class="ac-options">
    <section class="lc-block ac-option">
        <div class="ac-option-head">
            <span class="ac-option-ico">{!! icon('building') !!}</span>
            <div><h2>{{ __('Employer account') }}</h2><small>{{ __('Hospitals, clinics, nursing homes and agencies') }}</small></div>
        </div>
        <ul class="ac-ticks">
            <li>{!! icon('check') !!} {{ __('Post nursing and midwifery vacancies on the jobs board') }}</li>
            <li>{!! icon('check') !!} {{ __('Receive applications and CVs and move applicants through your shortlist') }}</li>
            <li>{!! icon('check') !!} {{ __('A verified organisation page that lists all your open jobs') }}</li>
        </ul>
        <p class="ac-note">{{ __('Jobs go live after the Academy verifies your organisation. An employer account needs its own mobile number, not your student login.') }}</p>
        @if (Route::has('employer.register'))
            <a href="{{ route('employer.register') }}" class="ac-link">{{ __('Ready now? Register as an employer') }} {!! icon('arrow-right') !!}</a>
        @endif
    </section>

    <section class="lc-block ac-option">
        <div class="ac-option-head">
            <span class="ac-option-ico">{!! icon('graduation') !!}</span>
            <div><h2>{{ __('Teacher or coaching account') }}</h2><small>{{ __('Instructors, tutors and coaching centres') }}</small></div>
        </div>
        <ul class="ac-ticks">
            <li>{!! icon('check') !!} {{ __('Run your own courses: lessons, notes, files and live classes') }}</li>
            <li>{!! icon('check') !!} {{ __('Build question sets and exams for your students') }}</li>
            <li>{!! icon('check') !!} {{ __('Answer doubts, send announcements and follow each student\'s progress') }}</li>
            <li>{!! icon('check') !!} {{ __('Earnings and payouts in one panel') }}</li>
        </ul>
        <p class="ac-note">{{ __('Our team checks your subjects and experience, then invites you to the teacher panel by email.') }}</p>
        @if (Route::has('teachers.index'))
            <a href="{{ route('teachers.index') }}" class="ac-link">{{ __('See our teachers') }} {!! icon('arrow-right') !!}</a>
        @endif
    </section>
</div>

<ol class="ac-steps" aria-label="{{ __('How it works') }}">
    <li><b>{{ num(1) }}</b><span><strong>{{ __('Send a request') }}</strong>{{ __('Tell us about your organisation or teaching.') }}</span></li>
    <li><b>{{ num(2) }}</b><span><strong>{{ __('We call you') }}</strong>{{ __('Usually within two working days.') }}</span></li>
    <li><b>{{ num(3) }}</b><span><strong>{{ __('Your account opens') }}</strong>{{ __('You get a separate login for your business tools.') }}</span></li>
</ol>

<section class="lc-block ac-apply" id="apply">
    <div class="lc-block-head"><h2>{{ __('Request a business account') }}</h2></div>
    @auth
        @include('site.partials.errors')
        <form method="POST" action="{{ route('business.apply.store') }}" class="ac-form">
            @csrf
            <fieldset class="ac-types">
                <legend>{{ __('What do you need?') }}</legend>
                @foreach (\App\Models\BusinessApplication::TYPES as $key => $label)
                    <label class="ac-type">
                        <input type="radio" name="type" value="{{ $key }}" @checked(old('type', 'teacher') === $key) required>
                        <span>{{ __($label) }}</span>
                    </label>
                @endforeach
            </fieldset>
            <div class="ac-form-row">
                <div class="field">
                    <label for="business_name">{{ __('Business or organisation name') }}</label>
                    <input class="input" id="business_name" name="business_name" value="{{ old('business_name') }}" maxlength="150" required autocomplete="organization">
                    <div class="hint">{{ __('A teacher can write their own name.') }}</div>
                </div>
                <div class="field">
                    <label for="phone">{{ __('Contact mobile') }}</label>
                    <input class="input" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20" inputmode="tel" required autocomplete="tel">
                    <div class="hint">{{ __('We call this number about your request.') }}</div>
                </div>
            </div>
            <div class="field">
                <label for="details">{{ __('About your business') }}</label>
                <textarea class="textarea" id="details" name="details" rows="5" minlength="20" maxlength="2000" required>{{ old('details') }}</textarea>
                <div class="hint">{{ __('Employers: location, number of beds or staff, and the posts you hire for. Teachers: subjects, experience and what you want to sell.') }}</div>
            </div>
            <button class="tbtn tbtn-red">{!! icon('send') !!} {{ __('Send request') }}</button>
        </form>

        @if ($applications->isNotEmpty())
            <h3 class="ac-sub">{{ __('Your requests') }}</h3>
            <ul class="ac-requests">
                @foreach ($applications as $a)
                    <li>
                        <span class="ac-req-text"><strong>{{ $a->business_name }}</strong><small>{{ $a->typeLabel() }} · {{ local_date($a->created_at, 'd M Y, h:i A') }}</small></span>
                        <span class="ac-status ac-status-{{ $a->status }}">{{ $a->statusLabel() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    @else
        <p class="ac-note">{{ __('Log in with your student account to send a request. It takes a minute.') }}</p>
        <div class="ac-empty-links">
            <a href="{{ route('business.apply.login') }}" class="tbtn tbtn-red">{!! icon('log-in') !!} {{ __('Log in to apply') }}</a>
            <a href="{{ route('register') }}" class="tbtn tbtn-ghostdark">{{ __('Sign up free') }}</a>
        </div>
    @endauth
</section>
@endsection
