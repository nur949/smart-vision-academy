@extends('layouts.admin')
@section('title', 'Enrollment '.$enrollment->enrollment_no)
@section('pretitle', 'Enrollments')
@section('actions')
    <a href="{{ route('admin.enrollments.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All enrollments</a>
    <a href="{{ route('admin.students.show', $enrollment->user_id) }}" class="btn btn-outline-secondary">{!! icon('user') !!} Student profile</a>
@endsection

@php $e = $enrollment; $ad = $e->admission ?? []; @endphp

@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Application</h3>
                <div class="card-actions"><span class="badge fs-5 {{ status_badge($e->isExpired() && $e->status === 'approved' ? 'expired' : $e->status) }}">{{ $e->statusLabel() }}</span></div>
            </div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Student</dt><dd><strong>{{ $e->user->name }}</strong></dd>
                    <dt>Mobile</dt><dd>{{ $e->user->phone ?: '-' }}</dd>
                    <dt>Email</dt><dd>{{ $e->user->email ?: '-' }}</dd>
                    <dt>Course</dt><dd>{{ $e->course->title }} @if ($e->course->code)<code>{{ $e->course->code }}</code>@endif</dd>
                    <dt>Preferred batch</dt><dd>{{ $e->batch?->name ?? 'Not chosen' }}</dd>
                    @foreach ([
                        'father_name' => "Father's / guardian's name", 'institution' => 'Institution', 'programme' => 'Current programme',
                        'session' => 'Session / year', 'bnmc_reg_no' => 'BNMC registration no.', 'bnmc_reg_date' => 'BNMC registration date',
                        'address' => 'Address', 'district' => 'District', 'guardian_phone' => 'Guardian mobile', 'note' => 'Student note', 'source' => 'Source',
                    ] as $k => $label)
                        @if (! empty($ad[$k]))<dt>{{ $label }}</dt><dd>{{ $ad[$k] }}</dd>@endif
                    @endforeach
                    <dt>Applied</dt><dd>{{ dhaka_time($e->created_at) }}</dd>
                </dl>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Payment details submitted</h3></div>
            <div class="card-body">
                <dl class="dl-grid">
                    <dt>Course price</dt><dd>{{ money($e->course->price()) }}</dd>
                    <dt>Amount paid</dt><dd><strong>{{ money($e->amount) }}</strong> @if ((float) $e->amount < $e->course->price())<span class="badge bg-yellow-lt ms-1">Less than price</span>@endif</dd>
                    <dt>Method</dt><dd>{{ strtoupper((string) $e->payment_method) ?: '-' }}</dd>
                    <dt>Sender number</dt><dd class="font-monospace">{{ $e->sender_number ?: '-' }}</dd>
                    <dt>Transaction ID</dt><dd class="font-monospace">{{ $e->transaction_id ?: '-' }}@if ($e->transaction_id && \App\Support\TrxGuard::inUse($e->transaction_id, 'enrollments', $e->id))<span class="badge bg-red text-white ms-1">Used on another record</span>@endif
                        @if ($duplicateTrx->isNotEmpty())<div class="text-danger small mt-1">{!! icon('alert') !!} Same transaction ID used on: {{ $duplicateTrx->implode(', ') }}</div>@endif
                    </dd>
                    <dt>Paid at</dt><dd>{{ $e->paid_at ? dhaka_time($e->paid_at) : '-' }}</dd>
                </dl>
                @if ($e->payment_proof)
                    <div class="mt-3">
                        <div class="form-label">Payment proof</div>
                        @if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $e->payment_proof))
                            <a href="{{ route('admin.file', ['path' => $e->payment_proof]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.file', ['path' => $e->payment_proof]) }}" class="proof-img" alt="Payment proof"></a>
                        @else
                            <a href="{{ route('admin.file', ['path' => $e->payment_proof]) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('file-text') !!} Open proof file</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        @if ($others->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Other enrollments of this student</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($others as $o)
                        <a href="{{ route('admin.enrollments.show', $o) }}" class="list-group-item list-group-item-action d-flex justify-content-between">
                            <span><code>{{ $o->enrollment_no }}</code> {{ $o->course?->title }}</span>
                            <span class="badge {{ status_badge($o->status) }}">{{ $o->statusLabel() }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        @includeIf('admin.grow.enrollment-panel', ['e' => $e])
        @if (in_array($e->status, ['pending', 'correction', 'rejected']))
            <form method="POST" action="{{ route('admin.enrollments.action', $e) }}" class="card mb-3 border-teal">
                @csrf
                <input type="hidden" name="action" value="approve">
                <div class="card-header"><h3 class="card-title">{!! icon('check-circle') !!} Approve and open LMS access</h3></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Assign batch</label>
                        <select name="batch_id" class="form-select">
                            <option value="">No batch</option>
                            @foreach ($e->course->batches as $b)
                                <option value="{{ $b->id }}" @selected($e->batch_id == $b->id)>{{ $b->name }} @if ($b->start_date) (starts {{ dhaka_date($b->start_date) }}) @endif</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3"><label class="form-label">Access from</label><input type="date" name="access_starts_at" class="form-control" value="{{ now()->toDateString() }}"></div>
                        <div class="col-6 mb-3"><label class="form-label">Access until</label><input type="date" name="access_ends_at" class="form-control" value="{{ $e->course->access_days ? now()->addDays($e->course->access_days)->toDateString() : '' }}"></div>
                    </div>
                    <div class="form-hint mb-3">Leave "until" empty to use the course access duration or the batch end date.</div>
                    <textarea name="note" class="form-control mb-3" rows="2" placeholder="Remark for the record (optional)"></textarea>
                    <button class="btn btn-primary w-100 justify-content-center">Approve enrollment</button>
                </div>
            </form>

            <form method="POST" action="{{ route('admin.enrollments.action', $e) }}" class="card mb-3">
                @csrf
                <div class="card-body">
                    <div class="form-section-title">Cannot verify the payment?</div>
                    <textarea name="note" class="form-control mb-2" rows="2" placeholder="Tell the student what to fix, for example: transaction ID not found" required></textarea>
                    <div class="d-flex gap-2">
                        <button name="action" value="correction" class="btn btn-outline-warning flex-fill justify-content-center">Request correction</button>
                        <button name="action" value="reject" class="btn btn-outline-danger flex-fill justify-content-center">Reject</button>
                    </div>
                </div>
            </form>
        @endif

        @if (in_array($e->status, ['approved', 'completed', 'expired']))
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Access</h3></div>
                <div class="card-body">
                    <dl class="dl-grid mb-3">
                        <dt>Verified by</dt><dd>{{ $e->verifier?->name ?? '-' }} {{ $e->verified_at ? '('.dhaka_time($e->verified_at).')' : '' }}</dd>
                        <dt>Access from</dt><dd>{{ dhaka_date($e->access_starts_at) ?: '-' }}</dd>
                        <dt>Access until</dt><dd>{{ $e->access_ends_at ? dhaka_date($e->access_ends_at) : 'No expiry' }}</dd>
                        <dt>Progress</dt><dd>{{ $e->progress() }}%</dd>
                    </dl>
                    <form method="POST" action="{{ route('admin.enrollments.action', $e) }}">
                        @csrf
                        <input type="hidden" name="action" value="access">
                        <label class="form-label">Batch</label>
                        <select name="batch_id" class="form-select mb-2">
                            <option value="">No batch</option>
                            @foreach ($e->course->batches as $b)<option value="{{ $b->id }}" @selected($e->batch_id == $b->id)>{{ $b->name }}</option>@endforeach
                        </select>
                        <label class="form-label">Access until</label>
                        <input type="date" name="access_ends_at" class="form-control mb-2" value="{{ optional($e->access_ends_at)->toDateString() }}">
                        <button class="btn btn-outline-primary w-100 justify-content-center">Update batch / extend access</button>
                    </form>
                    <form method="POST" action="{{ route('admin.enrollments.action', $e) }}" class="d-flex gap-2 mt-3">
                        @csrf
                        @if ($e->status === 'approved')
                            <button name="action" value="complete" class="btn btn-outline-success flex-fill justify-content-center">Mark completed</button>
                            <button name="action" value="expire" class="btn btn-outline-danger flex-fill justify-content-center">Close access now</button>
                        @else
                            <button name="action" value="approve" class="btn btn-outline-primary flex-fill justify-content-center">Re-open access</button>
                        @endif
                    </form>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.enrollments.action', $e) }}" class="card mb-3">
            @csrf
            <input type="hidden" name="action" value="note">
            <div class="card-body">
                <div class="form-section-title">Private note</div>
                <textarea name="note" class="form-control mb-2" rows="3">{{ $e->admin_note }}</textarea>
                <button class="btn btn-sm btn-outline-secondary">Save note</button>
            </div>
        </form>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Verification history</h3></div>
            <div class="card-body">
                <ul class="timeline-simple">
                    @forelse ($history as $h)
                        <li><div class="small fw-medium">{{ $h->description }}</div><div class="small text-secondary">{{ $h->user?->name ?? 'System' }}, {{ dhaka_time($h->created_at) }}</div></li>
                    @empty
                        <li><div class="small text-secondary">No actions yet.</div></li>
                    @endforelse
                    <li><div class="small fw-medium">Application submitted</div><div class="small text-secondary">{{ dhaka_time($e->created_at) }}</div></li>
                </ul>
                @if ($e->remarks)<div class="alert alert-info mt-2 mb-0 small">Last remark to student: {{ $e->remarks }}</div>@endif
            </div>
        </div>
    </div>
</div>
@endsection
