@extends('layouts.admin')
@section('title', 'Withdrawals')
@section('pretitle', 'Growth')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" class="form-control" value="{{ request('q') }}" placeholder="Withdrawal no, account, phone or name">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
        <div class="filter-chips ms-auto">
            @foreach (['pending' => 'To pay ('.$pendingCount.')', 'paid' => 'Paid', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)
                <a href="{{ route('admin.wallet.withdrawals', ['status' => $k]) }}" class="btn {{ $status === $k ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>
    @if ($status === 'pending')
        <div class="card-body border-bottom py-2 small text-secondary">The amount is already held from the student's wallet. Send the money by Send Money, then mark it paid with the transaction ID. Rejecting puts the amount back in the wallet.</div>
    @endif
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Withdrawal</th><th>Student</th><th class="text-end">Amount</th><th>Send to</th><th>{{ $status === 'pending' ? 'Action' : 'Result' }}</th></tr></thead>
            <tbody>
            @forelse ($rows as $w)
                <tr>
                    <td><code>{{ $w->withdrawal_no }}</code><div class="small text-secondary">{{ dhaka_time($w->created_at) }}</div></td>
                    <td>{{ $w->user?->name }}<div class="small text-secondary">{{ $w->user?->phone }}</div></td>
                    <td class="text-end">{{ money($w->amount) }}</td>
                    <td>{{ $w->methodLabel() }}<div><code>{{ $w->account_number }}</code></div></td>
                    <td>
                        @if ($w->status === 'pending')
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.decide', $w) }}" class="d-flex flex-wrap gap-1 mb-1" data-confirm="Mark {{ money($w->amount) }} to {{ $w->account_number }} as paid?">@csrf
                                <input type="hidden" name="result" value="paid">
                                <input name="reference" class="form-control form-control-sm" placeholder="Transaction ID (optional)" maxlength="80" style="max-width:190px">
                                <button class="btn btn-sm btn-success">Mark paid</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wallet.withdrawals.decide', $w) }}" class="d-flex flex-wrap gap-1" data-confirm="Reject and return {{ money($w->amount) }} to the wallet?">@csrf
                                <input type="hidden" name="result" value="rejected">
                                <input name="reason" class="form-control form-control-sm" placeholder="Reason" required maxlength="500" style="max-width:190px">
                                <button class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        @elseif ($w->status === 'paid')
                            <span class="badge bg-green-lt">Paid {{ $w->decided_at ? dhaka_time($w->decided_at, 'd M, h:i A') : '' }}</span>
                            <div class="small text-secondary">@if ($w->transaction_ref)<code>{{ $w->transaction_ref }}</code> @endif{{ $w->decider?->name }}</div>
                        @else
                            <span class="badge bg-red-lt">Rejected</span>
                            <div class="small text-secondary">{{ $w->admin_note }}@if ($w->decider) · {{ $w->decider->name }}@endif</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">Nothing here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())<div class="card-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
