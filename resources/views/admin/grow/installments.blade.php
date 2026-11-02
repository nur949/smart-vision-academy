@extends('layouts.admin')
@section('title', 'Installments')
@section('pretitle', 'Growth')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3 d-flex flex-wrap gap-2 align-items-center">
        <form method="GET" class="d-flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input name="q" class="form-control" value="{{ request('q') }}" placeholder="Enrollment no, phone, name or TrxID">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
        <div class="filter-chips ms-auto">
            @foreach (['pending' => 'Pending verification ('.$counts['pending'].')', 'overdue' => 'Overdue ('.$counts['overdue'].')', 'unpaid' => 'Unpaid', 'paid' => 'Paid', 'all' => 'All'] as $k => $l)
                <a href="{{ route('admin.grow.installments', ['status' => $k]) }}" class="btn {{ $status === $k ? 'active' : '' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Enrollment</th><th>Student</th><th>#</th><th class="text-end">Amount</th><th>Due</th><th>Payment</th><th>Status</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($rows as $i)
                @php $en = $i->enrollment; @endphp
                <tr>
                    <td><a href="{{ route('admin.enrollments.show', $en) }}"><code>{{ $en->enrollment_no }}</code></a><div class="small text-secondary">{{ $en->course?->title }}</div>@if ($en->suspended_at)<span class="badge bg-red-lt">Access paused</span>@endif</td>
                    <td>{{ $en->user?->name }}<div class="small text-secondary">{{ $en->user?->phone }}</div></td>
                    <td>{{ $i->sequence }}</td>
                    <td class="text-end">{{ money($i->amount) }}</td>
                    <td class="{{ $i->isOverdue() ? 'text-red' : '' }}">{{ dhaka_time($i->due_date, 'd M Y') }}</td>
                    <td class="small">
                        @if ($i->payment_method){{ $i->payment_method }}@endif
                        @if ($i->sender_number)<div>From {{ $i->sender_number }}</div>@endif
                        @if ($i->transaction_id)<div><code>{{ $i->transaction_id }}</code>@if (isset($dupes[strtoupper($i->transaction_id)]))<span class="badge bg-red-lt ms-1">Used {{ $dupes[strtoupper($i->transaction_id)] }} times</span>@endif</div>@endif
                        @if ($i->payment_reference && $i->payment_reference !== $i->transaction_id)<div class="text-secondary">{{ $i->payment_reference }}</div>@endif
                        @if ($i->paid_at)<div class="text-secondary">Paid {{ dhaka_time($i->paid_at, 'd M Y, h:i A') }}@if ($i->verifier) by {{ $i->verifier->name }}@endif</div>@endif
                    </td>
                    <td><span class="badge {{ $i->status === 'paid' ? 'bg-green-lt' : ($i->status === 'pending' ? 'bg-blue-lt' : ($i->isOverdue() ? 'bg-red-lt' : 'bg-yellow-lt')) }}">{{ $i->isOverdue() ? 'Overdue' : (\App\Models\EnrollmentInstallment::STATUSES[$i->status] ?? $i->status) }}</span></td>
                    <td class="text-nowrap">
                        @if (in_array($i->status, ['pending', 'unpaid'], true))
                            <form method="POST" action="{{ route('admin.grow.installments.decide', $i) }}" class="d-inline">
                                @csrf<input type="hidden" name="result" value="paid">
                                <button class="btn btn-sm btn-success" data-confirm="{{ $i->status === 'pending' ? 'Mark this payment as verified?' : 'Record this installment as paid (cash or other)?' }}">{{ $i->status === 'pending' ? 'Verify' : 'Mark paid' }}</button>
                            </form>
                        @endif
                        @if ($i->status === 'pending')
                            <form method="POST" action="{{ route('admin.grow.installments.decide', $i) }}" class="d-flex gap-1 mt-1">
                                @csrf<input type="hidden" name="result" value="reject">
                                <input name="note" class="form-control form-control-sm" placeholder="Reason" required maxlength="500" style="min-width:140px">
                                <button class="btn btn-sm btn-outline-danger">Send back</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">No installments here.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($rows->hasPages())<div class="card-footer">{{ $rows->links() }}</div>@endif
</div>
@endsection
