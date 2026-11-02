@extends('teach.layout')
@section('title', __('My payouts'))

@section('content')
<div class="row row-cards mb-3">
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <div class="kpi-value">{{ money($totals['paid'] ?? 0) }}</div>
            <div class="text-secondary small">{{ __('Paid so far') }}</div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card"><div class="card-body">
            <div class="kpi-value">{{ money($totals['pending'] ?? 0) }}</div>
            <div class="text-secondary small">{{ __('Not paid yet') }}</div>
        </div></div>
    </div>
</div>

<div class="card">
    <table class="table card-table table-vcenter">
        <thead><tr><th>{{ __('Month') }}</th><th class="text-end">{{ __('Amount') }}</th><th>{{ __('Basis') }}</th><th>{{ __('Status') }}</th><th>{{ __('Paid on') }}</th></tr></thead>
        <tbody>
        @forelse ($payouts as $p)
            <tr>
                <td class="text-nowrap">{{ $p->monthLabel() }}</td>
                <td class="text-end text-nowrap">{{ money($p->amount) }}</td>
                <td class="small">{{ $p->basis }}</td>
                <td><span class="badge {{ status_badge($p->status) }}">{{ __(\App\Models\TeacherPayout::STATUSES[$p->status] ?? $p->status) }}</span></td>
                <td class="small text-nowrap">
                    @if ($p->paid_at){{ local_date($p->paid_at, 'd M Y') }}@endif
                    @if ($p->method)<div class="text-secondary">{{ __(\App\Models\TeacherPayout::METHODS[$p->method] ?? $p->method) }}@if ($p->reference) · {{ $p->reference }}@endif</div>@endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-5">{{ __('No payout records yet. The accounts office adds them each month.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($payouts->hasPages())<div class="card-footer">{{ $payouts->links() }}</div>@endif
</div>
@endsection
