@extends('layouts.admin')
@section('title', 'Payment verification')
@section('pretitle', 'Operations')

@section('content')
@php $dupTrx = \App\Support\TrxGuard::duplicates($enrollments->pluck('transaction_id')->merge($orders->pluck('transaction_id'))->merge($trainings->pluck('transaction_id'))); @endphp
<div class="alert alert-info">Manual payments never open access on their own. Check each transaction in the bKash, Nagad, Rocket or bank statement, then approve.</div>
@if ($dupTrx)<div class="alert alert-danger">{!! icon('alert') !!} {{ count($dupTrx) }} transaction ID(s) below are used on more than one record. Check them before approving.</div>@endif
<div class="filter-chips mb-3">
    <a href="?tab=courses" class="btn {{ $tab === 'courses' ? 'active' : '' }}">Course admissions <span class="opacity-75">{{ $enrollments->count() }}</span></a>
    @if (auth()->user()->hasPermission('orders'))<a href="?tab=orders" class="btn {{ $tab === 'orders' ? 'active' : '' }}">Book orders <span class="opacity-75">{{ $orders->count() }}</span></a>@endif
    @if (auth()->user()->hasPermission('career'))<a href="?tab=training" class="btn {{ $tab === 'training' ? 'active' : '' }}">Training <span class="opacity-75">{{ $trainings->count() }}</span></a>@endif
    <a href="?tab=verified" class="btn {{ $tab === 'verified' ? 'active' : '' }}">Recently verified</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            @if ($tab === 'courses')
                <thead><tr><th>Enrollment</th><th>Student</th><th>Course</th><th>Amount</th><th>Method / sender</th><th>Transaction ID</th><th>Waiting</th><th></th></tr></thead>
                <tbody>
                @forelse ($enrollments as $e)
                    <tr>
                        <td><code>{{ $e->enrollment_no }}</code> @if ($e->status === 'correction')<span class="badge bg-blue-lt">Correction asked</span>@endif</td>
                        <td>{{ $e->user?->name }}<div class="small text-secondary">{{ $e->user?->phone }}</div></td>
                        <td class="small">{{ \Illuminate\Support\Str::limit($e->course?->title, 40) }}</td>
                        <td>{{ money($e->amount) }}</td>
                        <td class="small">{{ strtoupper((string) $e->payment_method) }}<div class="font-monospace text-secondary">{{ $e->sender_number }}</div></td>
                        <td class="font-monospace small">{{ $e->transaction_id ?: '-' }}@if ($e->transaction_id && isset($dupTrx[strtoupper($e->transaction_id)]))<span class="badge bg-red text-white ms-1" title="This transaction ID is used on {{ $dupTrx[strtoupper($e->transaction_id)] }} records">Duplicate</span>@endif</td>
                        <td class="small text-secondary">{{ $e->created_at->diffForHumans() }}</td>
                        <td><a href="{{ route('admin.enrollments.show', $e) }}" class="btn btn-sm btn-primary">Verify</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-secondary py-5">No course payments waiting.</td></tr>
                @endforelse
                </tbody>
            @elseif ($tab === 'orders')
                <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Method / sender</th><th>Transaction ID</th><th>Proof</th><th></th></tr></thead>
                <tbody>
                @forelse ($orders as $o)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $o) }}"><code>{{ $o->order_no }}</code></a></td>
                        <td>{{ $o->name }}<div class="small text-secondary">{{ $o->phone }}</div></td>
                        <td>{{ money($o->total) }}</td>
                        <td class="small">{{ $o->paymentMethodName() }}<div class="font-monospace text-secondary">{{ $o->sender_number }}</div></td>
                        <td class="font-monospace small">{{ $o->transaction_id ?: '-' }}@if ($o->transaction_id && isset($dupTrx[strtoupper($o->transaction_id)]))<span class="badge bg-red text-white ms-1" title="This transaction ID is used on {{ $dupTrx[strtoupper($o->transaction_id)] }} records">Duplicate</span>@endif</td>
                        <td>@if ($o->payment_proof)<a href="{{ route('admin.file', ['path' => $o->payment_proof]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon">{!! icon('eye') !!}</a>@endif</td>
                        <td>
                            <form method="POST" action="{{ route('admin.payments.order', $o) }}" class="btn-list flex-nowrap">@csrf
                                <button name="result" value="verified" class="btn btn-sm btn-outline-success">Verified</button>
                                <button name="result" value="failed" class="btn btn-sm btn-outline-danger">Not found</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">No order payments waiting.</td></tr>
                @endforelse
                </tbody>
            @elseif ($tab === 'training')
                <thead><tr><th>Registration</th><th>Participant</th><th>Training</th><th>Amount</th><th>Transaction ID</th><th></th></tr></thead>
                <tbody>
                @forelse ($trainings as $r)
                    <tr>
                        <td><a href="{{ route('admin.resource.edit', ['training-registrations', $r->id]) }}"><code>{{ $r->registration_no }}</code></a></td>
                        <td>{{ $r->name }}<div class="small text-secondary">{{ $r->phone }}</div></td>
                        <td class="small">{{ $r->training?->title }}</td>
                        <td>{{ money($r->amount) }}</td>
                        <td class="font-monospace small">{{ $r->transaction_id ?: '-' }}@if ($r->transaction_id && isset($dupTrx[strtoupper($r->transaction_id)]))<span class="badge bg-red text-white ms-1" title="This transaction ID is used on {{ $dupTrx[strtoupper($r->transaction_id)] }} records">Duplicate</span>@endif<div class="text-secondary">{{ strtoupper((string) $r->payment_method) }} {{ $r->sender_number }}</div></td>
                        <td>
                            <form method="POST" action="{{ route('admin.payments.training', $r) }}" class="btn-list flex-nowrap">@csrf
                                <button name="result" value="approved" class="btn btn-sm btn-outline-success">Approve</button>
                                <input name="reason" class="form-control form-control-sm" placeholder="Reason (for correction/reject)" style="max-width:180px">
                                <button name="result" value="correction" class="btn btn-sm btn-outline-warning">Ask correction</button>
                                <button name="result" value="rejected" class="btn btn-sm btn-outline-danger">Reject</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">No training payments waiting.</td></tr>
                @endforelse
                </tbody>
            @else
                <thead><tr><th>Type</th><th>Reference</th><th>Name</th><th>Amount</th><th>Transaction ID</th><th>Verified</th></tr></thead>
                <tbody>
                @forelse ($verified as $v)
                    <tr>
                        <td><span class="badge bg-secondary-lt">{{ $v['type'] }}</span></td>
                        <td><a href="{{ $v['url'] }}"><code>{{ $v['ref'] }}</code></a></td>
                        <td>{{ $v['who'] }}</td>
                        <td>{{ money($v['amount']) }}</td>
                        <td class="font-monospace small">{{ $v['trx'] }}</td>
                        <td class="small text-secondary">{{ dhaka_time($v['at']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Nothing verified yet.</td></tr>
                @endforelse
                </tbody>
            @endif
        </table>
    </div>
</div>
@endsection
