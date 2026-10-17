@extends('layouts.admin')
@section('title', $student->exists ? 'Edit student' : 'Add student')
@section('pretitle', 'Students')
@section('actions')
    <a href="{{ $student->exists ? route('admin.students.show', $student) : route('admin.students.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@section('content')
<form method="POST" action="{{ $student->exists ? route('admin.students.update', $student) : route('admin.students.store') }}" class="card" style="max-width:820px">
    @csrf
    @if ($student->exists) @method('PUT') @endif
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Full name <span class="text-danger">*</span></label><input class="form-control" name="name" value="{{ old('name', $student->name) }}" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Mobile <span class="text-danger">*</span></label><input class="form-control" name="phone" value="{{ old('phone', $student->phone) }}" required placeholder="01XXXXXXXXX"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="{{ old('email', $student->email) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">Institution</label><input class="form-control" name="institution" value="{{ old('institution', $student->institution) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">BNMC registration no.</label><input class="form-control" name="bnmc_reg_no" value="{{ old('bnmc_reg_no', $student->bnmc_reg_no) }}"></div>
            <div class="col-md-6 mb-3"><label class="form-label">District</label>
                <select class="form-select" name="district"><option value="">Choose</option>@foreach (\App\Models\Taxonomy::DISTRICTS as $d)<option @selected(old('district', $student->district) === $d)>{{ $d }}</option>@endforeach</select>
            </div>
            <div class="col-12 mb-3"><label class="form-label">Address</label><textarea class="form-control" name="address" rows="2">{{ old('address', $student->address) }}</textarea></div>
            <div class="col-md-6 mb-3"><label class="form-label">Account status</label>
                <select class="form-select" name="status"><option value="active" @selected(old('status', $student->status) === 'active')>Active</option><option value="suspended" @selected(old('status', $student->status) === 'suspended')>Suspended (cannot sign in)</option></select>
            </div>
            <div class="col-md-6 mb-3"><label class="form-label">{{ $student->exists ? 'Reset password' : 'Password' }}</label><input type="text" class="form-control" name="password" autocomplete="new-password" placeholder="{{ $student->exists ? 'Leave empty to keep' : 'Leave empty to generate one' }}"></div>
        </div>
    </div>
    <div class="card-footer"><button class="btn btn-primary">{!! icon('check') !!} Save student</button></div>
</form>
@endsection
