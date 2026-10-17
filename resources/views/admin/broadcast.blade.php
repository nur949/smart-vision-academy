@extends('layouts.admin')
@section('title', 'Send notification')
@section('pretitle', 'Operations')

@section('content')
<div class="row g-3">
    <div class="col-lg-8">
        <form method="POST" action="{{ route('admin.broadcast.send') }}" class="card">
            @csrf
            <div class="card-body">
                @if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
                <div class="mb-3">
                    <label class="form-label">Send to</label>
                    <div class="filter-chips">
                        @foreach (['all' => 'All active students', 'course' => 'Students of a course', 'batch' => 'One batch'] as $k => $l)
                            <label class="btn {{ old('audience', 'course') === $k ? 'active' : '' }}"><input type="radio" name="audience" value="{{ $k }}" class="d-none" @checked(old('audience', 'course') === $k)> {{ $l }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3" data-show-when="audience=course">
                        <label class="form-label">Course</label>
                        <select name="course_id" class="form-select"><option value="">Choose a course</option>@foreach ($courses as $id => $t)<option value="{{ $id }}" @selected((int) old('course_id') === $id)>{{ $t }}</option>@endforeach</select>
                    </div>
                    <div class="col-md-6 mb-3" data-show-when="audience=batch">
                        <label class="form-label">Batch</label>
                        <select name="batch_id" class="form-select"><option value="">Choose a batch</option>@foreach ($batches as $b)<option value="{{ $b->id }}" @selected((int) old('batch_id') === $b->id)>{{ $b->name }} ({{ $b->course?->title }})</option>@endforeach</select>
                    </div>
                </div>
                <div class="mb-3"><label class="form-label">Title</label><input name="title" class="form-control" maxlength="120" required value="{{ old('title') }}" placeholder="For example: Class moved to Friday"></div>
                <div class="mb-3"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="4" maxlength="1000" required>{{ old('message') }}</textarea><div class="form-hint">Bangla or English. Keep SMS messages short: one SMS holds about 70 Bangla characters.</div></div>
                <div class="mb-3"><label class="form-label">Link (optional)</label><input type="url" name="url" class="form-control" value="{{ old('url') }}" placeholder="https://"></div>
                <label class="form-check">
                    <input type="checkbox" name="sms" value="1" class="form-check-input" @checked(old('sms')) @disabled(! $smsReady)>
                    <span class="form-check-label">Also send by SMS</span>
                    @unless ($smsReady)<span class="form-check-description">Set up an SMS gateway in <a href="{{ route('admin.settings', 'sms') }}">Site settings, SMS</a> first.</span>@endunless
                </label>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">{!! icon('send') !!} Send</button></div>
        </form>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h3 class="card-title">Where students see it</h3>
            <p class="text-secondary mb-2">The message appears under the bell in the website and in My Learning notifications. Students with an email address also get it by email when email updates are on.</p>
            <p class="text-secondary mb-0">For a notice that everyone can read on the website, use <a href="{{ route('admin.resource.index', 'notices') }}">Notices</a> instead.</p>
        </div></div>
    </div>
</div>
@endsection
