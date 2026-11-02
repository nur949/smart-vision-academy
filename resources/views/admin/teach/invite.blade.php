@extends('layouts.admin')
@section('title', 'Invite a teacher')
@section('pretitle', 'Teachers')

@section('content')
<form method="POST" action="{{ route('admin.teachers.store') }}" enctype="multipart/form-data" class="row row-cards">
    @csrf
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="t-name">Full name</label>
                        <input id="t-name" name="name" class="form-control" maxlength="120" required value="{{ old('name') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="t-designation">Designation</label>
                        <input id="t-designation" name="designation" class="form-control" maxlength="120" value="{{ old('designation') }}" placeholder="Senior Staff Nurse, Instructor">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="t-email">Email</label>
                        <input id="t-email" type="email" name="email" class="form-control" maxlength="190" required value="{{ old('email') }}">
                        <div class="form-hint">The link to set a password goes here.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="t-phone">Mobile</label>
                        <input id="t-phone" name="phone" class="form-control" maxlength="20" required value="{{ old('phone') }}" placeholder="01712345678">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="t-bio">Short bio</label>
                        <textarea id="t-bio" name="bio" rows="4" class="form-control" maxlength="2000">{{ old('bio') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="t-photo">Photo</label>
                        <input id="t-photo" type="file" name="photo" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <div class="form-hint">Square photo, JPG, PNG or WebP, up to 4 MB.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="form-label">Assign courses</div>
                <div style="max-height:320px;overflow:auto">
                    @foreach ($courses as $c)
                        <label class="form-check">
                            <input type="checkbox" class="form-check-input" name="course_ids[]" value="{{ $c->id }}" @checked(in_array($c->id, (array) old('course_ids', [])))>
                            <span class="form-check-label">{{ $c->title }}@if ($c->instructor_id)<span class="text-secondary small"> (has a teacher)</span>@endif</span>
                        </label>
                    @endforeach
                </div>
                <div class="form-hint">Ticked courses move to this teacher. You can change it later on each course.</div>
            </div>
            <div class="card-footer">
                <button class="btn btn-primary w-100">{!! icon('send') !!} Create account and send link</button>
            </div>
        </div>
    </div>
</form>
@endsection
