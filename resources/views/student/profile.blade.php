@extends('layouts.student')
@section('title', __('My profile'))

@section('dash')
<div class="dash-head"><h1>{{ __('My profile') }}</h1></div>
<form method="POST" action="{{ route('student.profile.update') }}" enctype="multipart/form-data" class="panel">
    @csrf @method('PUT')
    @include('site.partials.errors')
    <div class="form-row">
        <div class="field"><label for="name">{{ __('Full name') }}</label><input class="input" id="name" name="name" value="{{ old('name', $user->name) }}" required></div>
        <div class="field"><label>{{ __('Mobile (login)') }}</label><input class="input" value="{{ $user->phone }}" disabled><div class="hint">{{ __('To change your mobile number, contact support.') }}</div></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="email">{{ __('Email') }}</label><input type="email" class="input" id="email" name="email" value="{{ old('email', $user->email) }}"></div>
        <div class="field"><label for="gender">{{ __('Gender') }}</label><select class="select" id="gender" name="gender"><option value="">{{ __('Prefer not to say') }}</option>@foreach (['female' => __('Female'), 'male' => __('Male'), 'other' => __('Other')] as $k => $l)<option value="{{ $k }}" @selected(old('gender', $user->gender) === $k)>{{ $l }}</option>@endforeach</select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="date_of_birth">{{ __('Date of birth') }}</label><input type="date" class="input" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', optional($user->date_of_birth)->toDateString()) }}"></div>
        <div class="field"><label for="district">{{ __('District') }}</label><select class="select" id="district" name="district"><option value="">{{ __('Choose') }}</option>@foreach (\App\Models\Taxonomy::DISTRICTS as $d)<option value="{{ $d }}" @selected(old('district', $user->district) === $d)>{{ __($d) }}</option>@endforeach</select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="institution">{{ __('Institution') }}</label><input class="input" id="institution" name="institution" value="{{ old('institution', $user->institution) }}"></div>
        <div class="field"><label for="bnmc_reg_no">{{ __('BNMC registration no.') }}</label><input class="input" id="bnmc_reg_no" name="bnmc_reg_no" value="{{ old('bnmc_reg_no', $user->bnmc_reg_no) }}"></div>
    </div>
    <div class="field"><label for="address">{{ __('Address') }}</label><textarea class="textarea" id="address" name="address" rows="2" style="min-height:70px">{{ old('address', $user->address) }}</textarea></div>
    <div class="field"><label for="avatar">{{ __('Photo') }}</label><input type="file" class="input" id="avatar" name="avatar" accept="image/*"></div>
    <h2 style="font-size:1.1rem" class="mt-3">{{ __('Change password') }}</h2>
    <div class="form-row-3">
        <div class="field"><label for="current_password">{{ __('Current password') }}</label><input type="password" class="input" id="current_password" name="current_password" autocomplete="current-password"></div>
        <div class="field"><label for="password">{{ __('New password') }}</label><input type="password" class="input" id="password" name="password" autocomplete="new-password"></div>
        <div class="field"><label for="password_confirmation">{{ __('Confirm') }}</label><input type="password" class="input" id="password_confirmation" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <button class="btn btn-primary">{!! icon('check') !!} {{ __('Save profile') }}</button>
</form>

@if ($devices->isNotEmpty())
<div class="panel mt-3">
    <div class="panel-head"><h2>{!! icon('smartphone') !!} {{ __('Logged-in devices') }}</h2>
        <form method="POST" action="{{ route('student.profile.devices.logout') }}">@csrf<button class="btn btn-sm btn-ghost">{{ __('Log out other devices') }}</button></form>
    </div>
    <p class="small muted">{{ __('Your account can stay logged in on :n devices at a time. Logging in on a new one signs out the oldest.', ['n' => num((int) setting('max_devices', 2))]) }}</p>
    @foreach ($devices as $d)
        <div class="schedule-item"><span class="when when-device" style="background:#f3f4f6;color:#111827">{!! icon(str_contains($d->label, 'Android') || str_contains($d->label, 'iPhone') ? 'smartphone' : 'monitor') !!}</span><div style="flex:1;min-width:0"><strong style="color:var(--ink)">{{ $d->label }}</strong>@if ($d->id === $currentSession) <span class="tag tag-green">{{ __('This device') }}</span>@endif<div class="small muted">{{ $d->ip }} · {{ __('last active :time', ['time' => local_date($d->at, 'd M Y, h:i A')]) }}</div></div></div>
    @endforeach
</div>
@endif
@endsection
