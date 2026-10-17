@extends('layouts.admin')
@section('title', 'Book orders')
@section('pretitle', 'Publications')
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
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="{{ request()->fullUrlWithQuery(['status' => null, 'page' => null]) }}" class="btn {{ request('status') ? '' : 'active' }}">All</a>
            @foreach (\App\Models\Order::STATUSES as $k => $l)
                <a href="{{ request()->fullUrlWithQuery(['status' => $k, 'page' => null]) }}" class="btn {{ request('status') === $k ? 'active' : '' }}">{{ $l }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>
            @endforeach
        </div>
        <form class="d-flex flex-wrap gap-2" method="GET">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <div class="input-icon" style="min-width:260px"><span class="input-icon-addon">{!! icon('search') !!}</span><input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Order ID, name, mobile, trx, tracking"></div>
            <select name="payment" class="form-select w-auto" data-autosubmit><option value="">Any payment</option>@foreach (\App\Models\Order::PAYMENT_STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('payment') === $k)>{{ $l }}</option>@endforeach</select>
            <input type="date" name="from" value="{{ request('from') }}" class="form-control w-auto">
            <input type="date" name="to" value="{{ request('to') }}" class="form-control w-auto">
            <button class="btn btn-outline-secondary">Apply</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th>Order</th><th>Customer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th></th></tr></thead>
            <tbody>
            @forelse ($orders as $o)
                <tr>
                    <td><a href="{{ route('admin.orders.show', $o) }}"><code>{{ $o->order_no }}</code></a>@unless ($o->user_id)<div class="small text-secondary">Guest</div>@endunless</td>
                    <td>{{ $o->name }}<div class="small text-secondary">{{ $o->phone }}, {{ $o->district }}</div></td>
                    <td>{{ $o->items_count }}</td>
                    <td class="text-nowrap">{{ money($o->total) }}</td>
                    <td><div class="small">{{ $o->paymentMethodName() }}</div><span class="badge {{ status_badge($o->payment_status) }}">{{ $o->paymentLabel() }}</span></td>
                    <td><span class="badge {{ status_badge($o->status) }}">{{ $o->statusLabel() }}</span></td>
                    <td class="small text-secondary text-nowrap">{{ dhaka_time($o->created_at) }}</td>
                    <td class="text-nowrap"><a href="{{ route('admin.orders.show', $o) }}" class="btn btn-sm btn-outline-primary">Open</a> <a href="{{ route('admin.orders.invoice', $o) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Invoice">{!! icon('printer') !!}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">No orders match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($orders->hasPages())<div class="card-footer d-flex"><p class="m-0 text-secondary">{{ $orders->total() }} orders</p><div class="ms-auto">{{ $orders->links() }}</div></div>@endif
</div>
@endsection
