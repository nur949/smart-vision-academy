@extends('layouts.admin')
@section('title', 'Reports')
@section('pretitle', 'Governance')
@section('actions')
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{!! icon('download') !!} Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel (.xlsx)</a>
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
        </div>
    </div>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="filter-chips mb-3">
            @foreach ($reports as $k => $l)<a href="{{ request()->fullUrlWithQuery(['report' => $k]) }}" class="btn {{ $report === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="report" value="{{ $report }}">
            <label class="text-secondary small">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control w-auto">
            <label class="text-secondary small">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control w-auto">
            @if (in_array($report, ['enrollments', 'sales', 'stock'], true))
                <select name="category" class="form-select w-auto"><option value="">All categories</option>@foreach ($report === 'enrollments' ? $courseCats : $bookCats as $id => $n)<option value="{{ $id }}" @selected(request('category') == $id)>{{ $n }}</option>@endforeach</select>
            @endif
            @if ($report === 'payments')
                <select name="status" class="form-select w-auto"><option value="">Any status</option>@foreach (['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
                <select name="method" class="form-select w-auto"><option value="">Any method</option>@foreach (\App\Models\PaymentMethod::orderBy('sort_order')->pluck('name', 'code')->put('cod', 'Cash on delivery') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select>
            @endif
            <button class="btn btn-primary">Run report</button>
            <span class="text-secondary small ms-2">More detailed exports with status and category filters are on each list screen (Enrollments, Orders, Students, Inquiries, Resources).</span>
        </form>
    </div>
</div>

@if ($summary)
    <div class="row row-cards mb-3">
        @foreach ($summary as $l => $v)
            <div class="col-sm-4 col-lg-3"><div class="card"><div class="card-body"><div class="kpi-value">{{ $v }}</div><div class="small text-secondary">{{ $l }}</div></div></div></div>
        @endforeach
    </div>
@endif

<div class="card">
    <div class="card-header"><h3 class="card-title">{{ $reports[$report] }}</h3><div class="card-actions small text-secondary">{{ dhaka_date($from) }} to {{ dhaka_date($to) }}</div></div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr>@foreach ($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>@foreach ($row as $cell)<td>{{ is_float($cell) ? number_format($cell, 2) : $cell }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" class="text-center text-secondary py-5">No data in this period.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
