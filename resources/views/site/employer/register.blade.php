@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Post jobs for nurses and midwives'))
@section('description', __('Register your hospital, NGO or agency and post nursing, midwifery and health jobs on Smart Vision Academy.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), 'For employers' => null], 'title' => 'Hire *nurses and midwives*', 'text' => 'Register your organisation, get verified, and post jobs that reach students and working nurses across Bangladesh.'])
@include('site.jobs._assets')

<section class="page-body">
    <div class="container jb-detail">
        <form method="POST" action="{{ route('employer.register.store') }}" enctype="multipart/form-data" class="jb-main jb-apply-form">
            @csrf
            @auth
                <div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ __('You are signed in with a learner account. Log out first, then register the employer account with the company contact.') }}</span></div>
            @endauth
            @if ($errors->any())<div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ __('Please fix the marked fields.') }}</span></div>@endif

            <div class="jb-block">
                <h2>{{ __('Organisation') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Organisation name') }} *</span><input name="company_name" class="input" required maxlength="150" value="{{ old('company_name') }}">@error('company_name')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Type') }} *</span>
                        <select name="type" class="select" required>@foreach (\App\Models\Employer::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ __($l) }}</option>@endforeach</select>
                    </label>
                    <label class="field"><span>{{ __('District or city') }}</span><input name="district" class="input" maxlength="80" value="{{ old('district') }}"></label>
                    <label class="field"><span>{{ __('Country') }} *</span><input name="country" class="input" required maxlength="80" value="{{ old('country', 'Bangladesh') }}"></label>
                    <label class="field"><span>{{ __('Website') }}</span><input type="url" name="website" class="input" maxlength="255" placeholder="https://" value="{{ old('website') }}">@error('website')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Trade licence, registration or RL number') }}</span><input name="registration_no" class="input" maxlength="100" value="{{ old('registration_no') }}"></label>
                </div>
                <label class="field"><span>{{ __('Address') }}</span><input name="address" class="input" maxlength="255" value="{{ old('address') }}"></label>
                <label class="field"><span>{{ __('Registration document (PDF or photo, up to 5 MB)') }}</span><input type="file" name="document" class="input" accept=".pdf,.jpg,.jpeg,.png">@error('document')<small class="err">{{ $message }}</small>@enderror</label>
                <p class="jb-muted small">{{ __('Only Academy staff see this document. It helps us verify your organisation faster.') }}</p>
            </div>

            <div class="jb-block">
                <h2>{{ __('Contact person and login') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Full name') }} *</span><input name="contact_name" class="input" required maxlength="120" value="{{ old('contact_name') }}">@error('contact_name')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Designation') }}</span><input name="contact_designation" class="input" maxlength="120" placeholder="{{ __('For example: HR Manager') }}" value="{{ old('contact_designation') }}"></label>
                    <label class="field"><span>{{ __('Mobile number') }} *</span><input name="contact_phone" class="input" required inputmode="tel" maxlength="20" value="{{ old('contact_phone') }}">@error('contact_phone')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Email') }} *</span><input type="email" name="contact_email" class="input" required maxlength="150" value="{{ old('contact_email') }}">@error('contact_email')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Password') }} *</span><input type="password" name="password" class="input" required autocomplete="new-password">@error('password')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Confirm password') }} *</span><input type="password" name="password_confirmation" class="input" required autocomplete="new-password"></label>
                </div>
                <p class="jb-muted small">{{ __('Use at least 8 characters with upper and lower case letters, a number and a symbol.') }}</p>
                <label class="jb-check"><input type="checkbox" name="terms" value="1" @checked(old('terms')) required> {{ __('I am authorised to post jobs for this organisation, and every job I post is real and open.') }}</label>
                @error('terms')<small class="err">{{ __('Please confirm before you register.') }}</small>@enderror
                <div class="jb-factions jb-factions-row">
                    <button class="btn btn-primary">{{ __('Create employer account') }}</button>
                    <a href="{{ route('login') }}" class="btn btn-outline">{{ __('I already have an employer account') }}</a>
                </div>
            </div>
        </form>

        <aside class="jb-side">
            <div class="jb-apply">
                <h2>{{ __('How it works') }}</h2>
                <ol class="ep-steps">
                    <li><b>{{ __('Register') }}</b><span>{{ __('Your organisation and a contact person.') }}</span></li>
                    <li><b>{{ __('Get verified') }}</b><span>{{ __('The Academy checks the organisation, usually within one working day.') }}</span></li>
                    <li><b>{{ __('Post jobs') }}</b><span>{{ __('Each job is checked before it goes live.') }}</span></li>
                    <li><b>{{ __('Review applicants') }}</b><span>{{ __('Applications made on this site come to your dashboard with the CV.') }}</span></li>
                </ol>
                <p class="ep-free">{!! icon('gift') !!} {{ \App\Models\Employer::paidPosting() ? __('Job posts are sold as packages.') : __('Posting jobs is free right now.') }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
