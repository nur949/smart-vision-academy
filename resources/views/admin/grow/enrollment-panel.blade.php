{{-- Fee breakdown, referral, group and installments for one enrollment (admin enrollment page). --}}
@php
    $pr = $e->pricing ?? null;
    $insts = \App\Models\EnrollmentInstallment::where('enrollment_id', $e->id)->orderBy('sequence')->get();
    $ref = \App\Models\Referral::where('enrollment_id', $e->id)->with('referrer:id,name')->first();
    $gm = \App\Models\EnrollmentGroupMember::where('enrollment_id', $e->id)->with('group')->first();
@endphp
@if ($pr || $insts->isNotEmpty() || $ref || $gm)
<div class="card mb-3">
    <div class="card-header"><h3 class="card-title">{!! icon('tag') !!} Offers and fee</h3></div>
    <div class="card-body">
        @if ($pr)
            <dl class="row mb-0">
                <dt class="col-6">Course fee</dt><dd class="col-6 text-end">{{ money($pr['base'] ?? 0) }}</dd>
                @if (($pr['promo'] ?? 0) > 0)<dt class="col-6">{{ ! empty($pr['referral_code']) ? 'Referral '.$pr['referral_code'] : 'Group '.($pr['group_code'] ?? '') }}</dt><dd class="col-6 text-end">-{{ money($pr['promo']) }}</dd>@endif
                @if (($pr['credits'] ?? 0) > 0)<dt class="col-6">Account credit used</dt><dd class="col-6 text-end">-{{ money($pr['credits']) }}</dd>@endif
                <dt class="col-6">Total fee</dt><dd class="col-6 text-end"><strong>{{ money($pr['net'] ?? 0) }}</strong></dd>
                <dt class="col-6">Due with admission</dt><dd class="col-6 text-end"><strong>{{ money($pr['due_now'] ?? 0) }}</strong>@if ((float) $e->amount && abs((float) $e->amount - (float) ($pr['due_now'] ?? 0)) >= 1)<div class="text-red small">Student entered {{ money($e->amount) }}</div>@endif</dd>
            </dl>
        @endif
        @if ($ref)<div class="small mt-2">Referred by <a href="{{ route('admin.students.show', $ref->referrer_id) }}">{{ $ref->referrer?->name }}</a> ({{ $ref->code }}). Reward {{ money($ref->reward_amount) }}: {{ \App\Models\Referral::STATUSES[$ref->status] ?? $ref->status }}.</div>@endif
        @if ($gm)<div class="small mt-2">Group <code>{{ $gm->group?->code }}</code>: {{ $gm->group?->completed_at ? 'complete' : 'not complete yet' }}. Member discount {{ money($gm->discount_amount) }}{{ $gm->credited_at ? ' (given as credit)' : '' }}.</div>@endif
        @if ($insts->isNotEmpty())
            <div class="table-responsive mt-2">
                <table class="table table-sm mb-0">
                    <thead><tr><th>#</th><th class="text-end">Amount</th><th>Due</th><th>Status</th></tr></thead>
                    <tbody>@foreach ($insts as $i)<tr><td>{{ $i->sequence }}</td><td class="text-end">{{ money($i->amount) }}</td><td>{{ dhaka_time($i->due_date, 'd M Y') }}</td><td>{{ $i->isOverdue() ? 'Overdue' : (\App\Models\EnrollmentInstallment::STATUSES[$i->status] ?? $i->status) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
            <a href="{{ route('admin.grow.installments', ['status' => 'all', 'q' => $e->enrollment_no]) }}" class="small">Manage installments</a>
        @endif
        @if ($e->suspended_at)<div class="alert alert-danger mt-2 mb-0 small">Access paused since {{ dhaka_time($e->suspended_at, 'd M Y') }} for an overdue installment.</div>@endif
    </div>
</div>
@endif
