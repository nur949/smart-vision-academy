@extends('layouts.admin')
@section('title', $student->name)
@section('pretitle', 'Student profile')
@section('actions')
    <a href="{{ route('admin.students.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Students</a>
    <a href="{{ route('admin.students.edit', $student) }}" class="btn btn-outline-primary">{!! icon('edit') !!} Edit</a>
    @include('admin.partials.impersonate-button', ['target' => $student])
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                <span class="avatar avatar-xl mb-3 bg-teal-lt" @if ($student->avatar) style="background-image:url({{ media($student->avatar) }})" @endif>@unless ($student->avatar){{ initials($student->name) }}@endunless</span>
                <h3 class="mb-0">{{ $student->name }}</h3>
                <div class="text-secondary">{{ $student->institution }}</div>
                <span class="badge mt-2 {{ status_badge($student->status) }}">{{ $student->status }}</span>
            </div>
            <div class="card-body border-top">
                <dl class="dl-grid" style="grid-template-columns:110px 1fr">
                    <dt>Mobile</dt><dd>{{ $student->phone }}</dd>
                    <dt>Email</dt><dd>{{ $student->email ?: '-' }}</dd>
                    <dt>BNMC reg.</dt><dd>{{ $student->bnmc_reg_no ?: '-' }}</dd>
                    <dt>District</dt><dd>{{ $student->district ?: '-' }}</dd>
                    <dt>Address</dt><dd>{{ $student->address ?: '-' }}</dd>
                    <dt>Joined</dt><dd>{{ dhaka_time($student->created_at) }}</dd>
                    <dt>Last login</dt><dd>{{ $student->last_login_at ? dhaka_time($student->last_login_at) : '-' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Enrollments</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>ID</th><th>Course</th><th>Batch</th><th>Status</th><th>Progress</th><th>Access until</th></tr></thead>
                    <tbody>
                    @forelse ($student->enrollments as $e)
                        <tr>
                            <td><a href="{{ route('admin.enrollments.show', $e) }}"><code>{{ $e->enrollment_no }}</code></a></td>
                            <td class="small">{{ $e->course?->title }}</td>
                            <td class="small text-secondary">{{ $e->batch?->name ?? '-' }}</td>
                            <td><span class="badge {{ status_badge($e->status) }}">{{ $e->statusLabel() }}</span></td>
                            <td style="min-width:110px">@if ($e->status === 'approved')<div class="bar"><span style="width:{{ $e->progress() }}%"></span></div><span class="small text-secondary">{{ $e->progress() }}%</span>@else - @endif</td>
                            <td class="small text-secondary">{{ $e->access_ends_at ? dhaka_date($e->access_ends_at) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-secondary text-center py-4">No enrollments.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Exam attempts</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Exam</th><th>Marks</th><th>Merit</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse ($student->attempts->sortByDesc('id')->take(15) as $a)
                        <tr>
                            <td class="small"><a href="{{ route('admin.attempts.show', $a) }}">{{ $a->exam?->title }}</a></td>
                            <td>{{ (float) $a->final_marks }} / {{ (float) $a->total_marks }}</td>
                            <td>{{ $a->merit_position ?? '-' }}</td>
                            <td><span class="badge {{ status_badge($a->status) }}">{{ \App\Models\ExamAttempt::STATUSES[$a->status] ?? $a->status }}</span></td>
                            <td class="small text-secondary">{{ dhaka_time($a->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary text-center py-4">No exams taken.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Book orders</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Order</th><th>Total</th><th>Payment</th><th>Status</th><th>Date</th></tr></thead>
                    <tbody>
                    @forelse ($student->orders as $o)
                        <tr>
                            <td><a href="{{ route('admin.orders.show', $o) }}"><code>{{ $o->order_no }}</code></a></td>
                            <td>{{ money($o->total) }}</td>
                            <td><span class="badge {{ status_badge($o->payment_status) }}">{{ $o->paymentLabel() }}</span></td>
                            <td><span class="badge {{ status_badge($o->status) }}">{{ $o->statusLabel() }}</span></td>
                            <td class="small text-secondary">{{ dhaka_time($o->created_at) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-secondary text-center py-4">No orders.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
