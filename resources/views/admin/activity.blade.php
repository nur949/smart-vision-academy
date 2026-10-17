@extends('layouts.admin')
@section('title', 'Activity logs')
@section('pretitle', 'Governance')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="{{ request()->fullUrlWithQuery(['action' => null]) }}" class="btn {{ request('action') ? '' : 'active' }}">All</a>
            @foreach ($groups as $k => $l)<a href="{{ request()->fullUrlWithQuery(['action' => $k]) }}" class="btn {{ request('action') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
        </div>
        <form method="GET" class="d-flex flex-wrap gap-2">
            @if (request('action'))<input type="hidden" name="action" value="{{ request('action') }}">@endif
            <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Search description" style="max-width:260px">
            <select name="user" class="form-select w-auto" data-autosubmit><option value="">All staff</option>@foreach ($staff as $id => $n)<option value="{{ $id }}" @selected(request('user') == $id)>{{ $n }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control w-auto">
            <input type="date" name="to" value="{{ request('to') }}" class="form-control w-auto">
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>When (Dhaka)</th><th>Who</th><th>Action</th><th>What happened</th><th>Record</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="small text-nowrap">{{ dhaka_time($l->created_at) }}</td>
                    <td class="small">{{ $l->user?->name ?? 'System / guest' }}</td>
                    <td><span class="badge bg-secondary-lt">{{ $l->action }}</span></td>
                    <td class="small">{{ $l->description }}
                        @if ($l->properties)<details class="mt-1"><summary class="text-secondary">Details</summary><pre class="small mb-0 mt-1" style="white-space:pre-wrap">{{ json_encode($l->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre></details>@endif
                    </td>
                    <td class="small text-secondary">{{ $l->subjectLabel() }}</td>
                    <td class="small text-secondary font-monospace">{{ $l->ip }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">No activity recorded.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())<div class="card-footer">{{ $logs->links() }}</div>@endif
</div>
@endsection
