@extends('layouts.admin')
@section('title', 'Enrollments')
@section('pretitle', 'Coaching')
@section('actions')
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{!! icon('download') !!} Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel (.xlsx)</a>
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
        </div>
    </div>
    <a href="{{ route('admin.enrollments.create') }}" class="btn btn-primary">{!! icon('plus') !!} Manual enrollment</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="btn {{ request('status') ? '' : 'active' }}">All</a>
            @foreach (\App\Models\Enrollment::STATUSES as $k => $label)
                <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" class="btn {{ request('status') === $k ? 'active' : '' }}">{{ $label }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>
            @endforeach
        </div>
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="input-icon" style="min-width:260px">
                <span class="input-icon-addon">{!! icon('search') !!}</span>
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="ID, name, phone, transaction ID">
            </div>
            <select name="course" class="form-select w-auto" data-autosubmit>
                <option value="">All courses</option>
                @foreach ($courses as $id => $t)<option value="{{ $id }}" @selected(request('course') == $id)>{{ \Illuminate\Support\Str::limit($t, 45) }}</option>@endforeach
            </select>
            <select name="method" class="form-select w-auto" data-autosubmit>
                <option value="">All methods</option>
                @foreach ($methods as $code => $n)<option value="{{ $code }}" @selected(request('method') === $code)>{{ $n }}</option>@endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control w-auto" title="From">
            <input type="date" name="to" value="{{ request('to') }}" class="form-control w-auto" title="To">
            <button class="btn btn-outline-secondary">Apply</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Enrollment</th><th>Student</th><th>Course / batch</th><th>Payment</th><th>Status</th><th>Applied</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($items as $e)
                <tr>
                    <td><code>{{ $e->enrollment_no }}</code></td>
                    <td><div class="fw-medium">{{ $e->user?->name }}</div><div class="small text-secondary">{{ $e->user?->phone }}</div></td>
                    <td><div>{{ \Illuminate\Support\Str::limit($e->course?->title, 40) }}</div><div class="small text-secondary">{{ $e->batch?->name ?? 'No batch yet' }}</div></td>
                    <td><div>{{ money($e->amount) }} <span class="text-secondary small">{{ strtoupper((string) $e->payment_method) }}</span></div><div class="small text-secondary font-monospace">{{ $e->transaction_id }}</div></td>
                    <td><span class="badge {{ status_badge($e->isExpired() && $e->status === 'approved' ? 'expired' : $e->status) }}">{{ $e->statusLabel() }}</span></td>
                    <td class="small text-secondary text-nowrap">{{ dhaka_time($e->created_at) }}</td>
                    <td><a href="{{ route('admin.enrollments.show', $e) }}" class="btn btn-sm {{ in_array($e->status, ['pending', 'correction']) ? 'btn-primary' : 'btn-outline-primary' }}">{{ in_array($e->status, ['pending', 'correction']) ? 'Verify' : 'Open' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-5">No enrollments match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($items->hasPages())
        <div class="card-footer d-flex align-items-center"><p class="m-0 text-secondary">{{ $items->total() }} enrollments</p><div class="ms-auto">{{ $items->links() }}</div></div>
    @endif
</div>
@endsection
