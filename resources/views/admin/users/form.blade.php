@extends('layouts.admin')
@section('title', $user->exists ? 'Edit staff account' : 'Add staff account')
@section('pretitle', 'Staff and roles')
@section('actions')
    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@section('content')
<form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" style="max-width:760px">
    @csrf
    @if ($user->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name', $user->name) }}" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Designation</label><input class="form-control" name="designation" value="{{ old('designation', $user->designation) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email <span class="text-danger">*</span></label><input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Mobile</label><input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Role</label>
                <select name="role" class="form-select">@foreach ($roles as $k => $l)<option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $l }}</option>@endforeach</select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label">Status</label>
                <select name="status" class="form-select"><option value="active" @selected(old('status', $user->status) === 'active')>Active</option><option value="suspended" @selected(old('status', $user->status) === 'suspended')>Suspended</option></select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label">{{ $user->exists ? 'New password' : 'Password' }} @unless ($user->exists)<span class="text-danger">*</span>@endunless</label>
                <input type="password" class="form-control" name="password" autocomplete="new-password" @unless ($user->exists) required @endunless>
                <div class="form-hint">At least 10 characters, upper and lower case, and a number.</div>
            </div>
            @if ($user->exists && $user->hasTwoFactor())
                <div class="col-md-6 mb-3 d-flex align-items-end"><label class="form-check"><input type="checkbox" class="form-check-input" name="reset_2fa" value="1"><span class="form-check-label">Reset two-step verification (lost phone)</span></label></div>
            @endif
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary">{!! icon('check') !!} Save</button></div>
</form>
@endsection
