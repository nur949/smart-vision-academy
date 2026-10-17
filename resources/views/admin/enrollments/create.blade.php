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
        <p class="text-secondary">For walk-in or cash admissions. The student must already have an account.</p>
        <div class="mb-3"><label class="form-label">Student email or mobile <span class="text-danger">*</span></label><input class="form-control" name="student" value="{{ old('student') }}" required></div>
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
