@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Company profile'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => route('employer.dashboard'), 'Company profile' => null], 'title' => 'Company *profile*', 'text' => 'Shown on your public page and on every job you post.'])
@include('site.employer._nav')

<section class="page-body">
    <div class="container jb-detail">
        <form method="POST" action="{{ route('employer.profile.update') }}" enctype="multipart/form-data" class="jb-main jb-apply-form">
            @csrf @method('PUT')
            @if ($errors->any())<div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ __('Please fix the marked fields.') }}</span></div>@endif
            <div class="jb-block">
                <h2>{{ __('Organisation') }}</h2>
                <div class="ep-logo-row">
                    <span class="ep-logo">@if ($employer->logo)<img src="{{ media($employer->logo) }}" alt="" width="72" height="72">@else{{ initials($employer->company_name) }}@endif</span>
                    <label class="field"><span>{{ __('Logo (square, PNG or JPG, up to 2 MB)') }}</span><input type="file" name="logo" class="input" accept="image/png,image/jpeg,image/webp">@error('logo')<small class="err">{{ $message }}</small>@enderror</label>
                </div>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Organisation name') }} *</span><input name="company_name" class="input" required maxlength="150" value="{{ old('company_name', $employer->company_name) }}"></label>
                    <label class="field"><span>{{ __('Type') }} *</span><select name="type" class="select">@foreach (\App\Models\Employer::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type', $employer->type) === $k)>{{ __($l) }}</option>@endforeach</select></label>
                    <label class="field"><span>{{ __('District or city') }}</span><input name="district" class="input" maxlength="80" value="{{ old('district', $employer->district) }}"></label>
                    <label class="field"><span>{{ __('Country') }} *</span><input name="country" class="input" required maxlength="80" value="{{ old('country', $employer->country) }}"></label>
                    <label class="field"><span>{{ __('Website') }}</span><input type="url" name="website" class="input" maxlength="255" value="{{ old('website', $employer->website) }}">@error('website')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Trade licence, registration or RL number') }}</span><input name="registration_no" class="input" maxlength="100" value="{{ old('registration_no', $employer->registration_no) }}"></label>
                </div>
                <label class="field"><span>{{ __('Address') }}</span><input name="address" class="input" maxlength="255" value="{{ old('address', $employer->address) }}"></label>
                <label class="field"><span>{{ __('About the organisation') }}</span><textarea name="about" class="textarea" rows="5" maxlength="3000">{{ old('about', $employer->about) }}</textarea></label>
                <label class="field"><span>{{ __('Registration document') }}</span><input type="file" name="document" class="input" accept=".pdf,.jpg,.jpeg,.png">@if ($employer->document)<small class="jb-muted">{{ __('A document is on file. Upload again only to replace it.') }}</small>@endif</label>
                @if ($employer->isApproved())<p class="jb-muted small">{{ __('Changing the organisation name sends the account for a quick re-check.') }}</p>@endif
            </div>
            <div class="jb-block">
                <h2>{{ __('Contact person') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Full name') }} *</span><input name="contact_name" class="input" required maxlength="120" value="{{ old('contact_name', $employer->contact_name) }}"></label>
                    <label class="field"><span>{{ __('Designation') }}</span><input name="contact_designation" class="input" maxlength="120" value="{{ old('contact_designation', $employer->contact_designation) }}"></label>
                    <label class="field"><span>{{ __('Contact email') }}</span><input type="email" name="contact_email" class="input" maxlength="150" value="{{ old('contact_email', $employer->contact_email) }}"></label>
                    <label class="field"><span>{{ __('Mobile number') }}</span><input class="input" value="{{ phone_display($employer->contact_phone) }}" disabled></label>
                </div>
                <button class="btn btn-primary">{{ __('Save profile') }}</button>
            </div>
        </form>
        <aside class="jb-side">
            <div class="jb-apply">
                <h2>{{ __('Account') }}</h2>
                <p><span class="jb-status jb-status-{{ $employer->isApproved() ? 'selected' : 'interview' }}">{{ __(\App\Models\Employer::STATUSES[$employer->status] ?? $employer->status) }}</span></p>
                @if ($employer->isApproved())<a href="{{ $employer->url() }}" class="jb-track-link">{{ __('See your public company page') }} {!! icon('arrow-right') !!}</a>@endif
                <p class="jb-muted small">{{ __('To change the login mobile number, contact the Academy.') }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
