@extends('layouts.admin')
@section('title', 'Exam purchases')
@section('pretitle', 'Exams')

@section('content')
<div class="filter-chips mb-3">
    @foreach (\App\Models\ExamPurchase::STATUSES as $k => $label)
        <a href="{{ route('admin.exampro.purchases', ['status' => $k]) }}" class="btn {{ $status === $k ? 'active' : '' }}">{{ $label }} <span class="opacity-75">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>

<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex gap-2" style="max-width:420px">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" class="form-control" value="{{ request('q') }}" placeholder="Purchase no, transaction ID, name, mobile">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
    </div>
    @if ($status === 'pending')
        <div class="card-body border-bottom py-2 small text-secondary">Online (SSLCommerz) purchases confirm themselves. Rows without a transaction ID are online checkouts the student has not finished.</div>
    @endif
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Purchase</th><th>Student</th><th>Item</th><th class="text-end">Amount</th><th>Payment</th><th></th><th>{{ $status === 'pending' ? 'Action' : 'Result' }}</th></tr></thead>
            <tbody>
            @forelse ($purchases as $p)
                <tr>
                    <td><code>{{ $p->purchase_no }}</code><div class="small text-secondary">{{ dhaka_time($p->created_at) }}</div></td>
                    <td>{{ $p->user?->name }}<div class="small text-secondary">{{ $p->user?->phone }}</div></td>
                    <td>{{ $p->kind === 'pack' ? ($p->pack?->title ?? 'Test pack') : 'Monthly subscription' }}<div class="small text-secondary">{{ $p->days }} days</div></td>
                    <td class="text-end">{{ money($p->amount) }}</td>
                    <td>
                        <span class="text-uppercase small">{{ $p->payment_method }}</span>
                        @if ($p->sender_number)<div class="small text-secondary">From {{ $p->sender_number }}</div>@endif
                        @if ($p->transaction_id)<div><code>{{ $p->transaction_id }}</code>@if (isset($duplicates[strtoupper($p->transaction_id)]))<span class="badge bg-red-lt ms-1">Used {{ $duplicates[strtoupper($p->transaction_id)] }} times</span>@endif</div>@endif
                    </td>
                    <td>@if ($p->payment_proof)<a href="{{ route('admin.file', ['path' => $p->payment_proof]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Payment screenshot">{!! icon('eye') !!}</a>@endif</td>
                    <td>
                        @if ($p->status === 'pending' && $p->transaction_id)
                            <form method="POST" action="{{ route('admin.exampro.purchases.verify', $p) }}" class="btn-list flex-nowrap">@csrf
                                <button name="result" value="paid" class="btn btn-sm btn-outline-success">Verified</button>
                                <input name="reason" class="form-control form-control-sm" placeholder="Reason if not found" style="max-width:170px">
                                <button name="result" value="failed" class="btn btn-sm btn-outline-danger">Not found</button>
                            </form>
                        @elseif ($p->status === 'paid')
                            <span class="badge bg-green-lt">Paid {{ $p->paid_at ? dhaka_time($p->paid_at, 'd M') : '' }}</span>
                            <div class="small text-secondary">Until {{ $p->expires_at ? dhaka_time($p->expires_at, 'd M Y') : '-' }}@if ($p->verifier) · {{ $p->verifier->name }}@endif</div>
                        @elseif ($p->status === 'failed')
                            <span class="badge bg-red-lt">Not verified</span>@if ($p->admin_note)<div class="small text-secondary">{{ $p->admin_note }}</div>@endif
                        @else
                            <span class="badge">{{ \App\Models\ExamPurchase::STATUSES[$p->status] ?? $p->status }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-5">Nothing here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($purchases->hasPages())<div class="card-footer">{{ $purchases->links() }}</div>@endif
</div>
@endsection
