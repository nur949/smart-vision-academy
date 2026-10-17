@extends('layouts.admin')
@section('title', 'Manual enrollment')
@section('pretitle', 'Enrollments')
@section('actions')
    <a href="{{ route('admin.enrollments.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Back</a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.enrollments.store') }}" class="card" style="max-width:720px">
    @csrf
    <div class="card-body">
        <p class="text-secondary">For walk-in, offline or cash admissions. If no account exists for the mobile or email, a new student account is created with the name below.</p>
        <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Student email or mobile <span class="text-danger">*</span></label><input class="form-control" name="student" value="{{ old('student') }}" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Student name <span class="text-secondary">(for a new account)</span></label><input class="form-control" name="student_name" value="{{ old('student_name') }}"></div>
        </div>
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">No branch</option>
                    @foreach ($branches as $br)<option value="{{ $br->id }}" @selected(old('branch_id') == $br->id)>{{ $br->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">Mode</label>
                <select name="mode" class="form-select">
                    @foreach (\App\Models\Taxonomy::COURSE_MODES as $k => $v)<option value="{{ $k }}" @selected(old('mode', 'offline') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Course <span class="text-danger">*</span></label>
            <select name="course_id" class="form-select" required>
                <option value="">Choose a course</option>
                @foreach ($courses as $c)<option value="{{ $c->id }}" @selected(old('course_id') == $c->id)>{{ $c->title }} ({{ money($c->price()) }})</option>@endforeach
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Batch</label>
            <select name="batch_id" class="form-select">
                <option value="">No batch</option>
                @foreach ($courses as $c)
                    @foreach ($c->batches as $b)<option value="{{ $b->id }}">{{ $c->title }} / {{ $b->name }}</option>@endforeach
                @endforeach
            </select>
        </div>
        <div class="row">
            <div class="col-md-4 mb-3"><label class="form-label">Amount received</label><input type="number" step="0.01" class="form-control" name="amount" value="{{ old('amount') }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Method</label><input class="form-control" name="payment_method" value="{{ old('payment_method', 'cash') }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label">Receipt / transaction</label><input class="form-control" name="transaction_id" value="{{ old('transaction_id') }}"></div>
        </div>
        <label class="form-check"><input type="checkbox" class="form-check-input" name="approve" value="1" checked><span class="form-check-label">Approve now and open LMS access</span></label>
    </div>
    <div class="card-footer"><button class="btn btn-primary">{!! icon('check') !!} Create enrollment</button></div>
</form>
@endsection
