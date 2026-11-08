@extends('layouts.admin')
@section('title', 'Wallet recharges')
@section('pretitle', 'Growth')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" class="form-control" value="{{ request('q') }}" placeholder="Recharge no, TrxID, phone or name">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
        <div class="filter-chips ms-auto">
            @foreach (['pending' => 'To verify ('.$pendingCount.')', 'paid' => 'Added', 'failed' => 'Not verified', 'cancelled' => 'Not finished', 'all' => 'All'] as $k => $l)
                <a href="{{ route('admin.wallet.recharges', ['status' => $k]) }}" class="btn {{ $status === $k ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>
    @if ($status === 'pending')
        <div class="card-body border-bottom py-2 small text-secondary">Manual bKash, Nagad and Rocket transfers. Check the transaction ID in the merchant app before you verify. Online (SSLCommerz) recharges are added automatically after the gateway confirms them.</div>
    @endif
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Recharge</th><th>Student</th><th class="text-end">Amount</th><th>Payment</th><th class="w-1"></th><th>{{ $status === 'pending' ? 'Action' : 'Result' }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td><code>{{ $r->recharge_no }}</code><div class="small text-secondary">{{ dhaka_time($r->created_at) }}</div></td>
                    <td>{{ $r->user?->name }}<div class="small text-secondary">{{ $r->user?->phone }}</div></td>
                    <td class="text-end">{{ money($r->amount) }}</td>
                    <td class="small">
                        <span class="text-uppercase">{{ $r->payment_method }}</span>
                        @if ($r->sender_number)<div class="text-secondary">From {{ $r->sender_number }}</div>@endif
                        @if ($r->transaction_id)<div><code>{{ $r->transaction_id }}</code>@if (isset($dupes[strtoupper($r->transaction_id)]))<span class="badge bg-red-lt ms-1">Used {{ $dupes[strtoupper($r->transaction_id)] }} times</span>@endif</div>@endif
                        @if ($r->payment_reference && $r->payment_reference !== $r->transaction_id)<div class="text-secondary">{{ $r->payment_reference }}</div>@endif
                    </td>
                    <td>@if ($r->payment_proof)<a href="{{ route('admin.file', ['path' => $r->payment_proof]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Payment screenshot">{!! icon('eye') !!}</a>@endif</td>
                    <td>
                        @if ($r->status === 'pending' && ! $r->isOnline())
                            <form method="POST" action="{{ route('admin.wallet.recharges.verify', $r) }}" class="btn-list flex-nowrap">@csrf
                                <button name="result" value="paid" class="btn btn-sm btn-outline-success">Verified</button>
                                <input name="reason" class="form-control form-control-sm" placeholder="Reason if not found" maxlength="500" style="max-width:170px">
                                <button name="result" value="failed" class="btn btn-sm btn-outline-danger">Not found</button>
                            </form>
                        @elseif ($r->status === 'paid')
                            <span class="badge bg-green-lt">Added {{ $r->paid_at ? dhaka_time($r->paid_at, 'd M, h:i A') : '' }}</span>@if ($r->verifier)<div class="small text-secondary">{{ $r->verifier->name }}</div>@endif
                        @elseif ($r->status === 'failed')
                            <span class="badge bg-red-lt">Not verified</span>@if ($r->admin_note)<div class="small text-secondary">{{ $r->admin_note }}</div>@endif
                        @else
                            <span class="badge">{{ $r->statusLabel() }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-5">Nothing here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())<div class="card-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
