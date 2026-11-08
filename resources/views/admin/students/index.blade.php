@extends('layouts.admin')
@section('title', 'Students')
@section('pretitle', 'Operations')
@section('actions')
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{!! icon('download') !!} Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel (.xlsx)</a>
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
        </div>
    </div>
    <a href="{{ route('admin.students.create') }}" class="btn btn-primary">{!! icon('plus') !!} Add student</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <div class="input-icon" style="min-width:280px">
                <span class="input-icon-addon">{!! icon('search') !!}</span>
                <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Name, mobile, email, BNMC no., institution">
            </div>
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['status' => null, 'enrolled' => null]) }}" class="btn {{ request('status') || request('enrolled') ? '' : 'active' }}">All</a>
                <a href="{{ request()->fullUrlWithQuery(['enrolled' => 1, 'status' => null]) }}" class="btn {{ request('enrolled') ? 'active' : '' }}">Enrolled</a>
                <a href="{{ request()->fullUrlWithQuery(['status' => 'suspended', 'enrolled' => null]) }}" class="btn {{ request('status') === 'suspended' ? 'active' : '' }}">Suspended</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Student</th><th>Mobile</th><th>Institution</th><th>Enrollments</th><th>Orders</th><th>Tests</th><th>Status</th><th>Joined</th>@if (auth()->user()->isSuperAdmin())<th></th>@endif</tr></thead>
            <tbody>
            @forelse ($students as $s)
                <tr>
                    <td><a href="{{ route('admin.students.show', $s) }}" class="fw-medium text-reset">{{ $s->name }}</a><div class="small text-secondary">{{ $s->email }}</div></td>
                    <td>{{ $s->phone }}</td>
                    <td class="small text-secondary">{{ \Illuminate\Support\Str::limit($s->institution, 40) }}</td>
                    <td><span class="badge bg-secondary-lt">{{ $s->enrollments_count }}</span></td>
                    <td><span class="badge bg-secondary-lt">{{ $s->orders_count }}</span></td>
                    <td><span class="badge bg-secondary-lt">{{ $s->attempts_count }}</span></td>
                    <td><span class="badge {{ status_badge($s->status) }}">{{ $s->status }}</span></td>
                    <td class="small text-secondary">{{ dhaka_date($s->created_at) }}</td>
                    @if (auth()->user()->isSuperAdmin())<td class="text-end text-nowrap">@include('admin.partials.impersonate-button', ['target' => $s, 'size' => 'btn-sm'])</td>@endif
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-5">No students found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($students->hasPages())
        <div class="card-footer d-flex"><p class="m-0 text-secondary">{{ $students->total() }} students</p><div class="ms-auto">{{ $students->links() }}</div></div>
    @endif
</div>
@endsection
