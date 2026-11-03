@extends('layouts.admin')
@section('title', 'Dashboard')
@section('pretitle', 'Good '.(now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening')).', '.auth()->user()->name)

@section('content')
@php
    // Even rows on wide screens: 10 cards become 2 rows of 5 instead of 4 + 4 + 2.
    $kpiCount = count($kpi);
    $kpiCols = $kpiCount <= 4 ? max(1, $kpiCount) : (int) ceil($kpiCount / ceil($kpiCount / 5));
@endphp
<div class="kpi-grid mb-3" style="--kpi-cols: {{ $kpiCols }}">
    @foreach ($kpi as [$label, $value, $ic, $url, $tone])
        <a href="{{ $url }}" class="card card-link stat-card text-reset">
            <div class="card-body d-flex align-items-center gap-3">
                <span class="stat-icon {{ $tone }}">{!! icon($ic, 'icon icon-lg') !!}</span>
                <div class="min-w-0">
                    <div class="kpi-value">{{ $value }}</div>
                    <div class="text-secondary small">{{ $label }}</div>
                </div>
            </div>
        </a>
    @endforeach
</div>

<div class="row row-cards">
    <div class="col-lg-8">
        @if ($seriesColors)
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Last 14 days</h3>
                    <div class="card-actions small text-secondary d-flex gap-3 flex-wrap">
                        @foreach ($seriesColors as $name => $color)<span class="d-inline-flex align-items-center gap-1"><span style="width:10px;height:10px;border-radius:3px;background:{{ $color }}"></span>{{ $name }}</span>@endforeach
                    </div>
                </div>
                <div class="card-body">
                    @php
                        $trendMax = $trend->max(fn ($t) => max($t['values'] ?: [0]));
                        $max = max(1, $trendMax);
                    @endphp
                    @if (! $trendMax)
                        <div class="dash-empty">{!! icon('bar-chart') !!}<span>No enrollments or orders in the last 14 days.</span></div>
                    @else
                    <div class="dash-chart">
                        @foreach ($trend as $t)
                            <div class="col-day" title="{{ $t['label'] }}: {{ collect($t['values'])->map(fn ($v, $k) => $v.' '.strtolower($k))->join(', ') }}">
                                <div class="bars">
                                    @foreach ($t['values'] as $name => $v)<span style="background:{{ $seriesColors[$name] }};height:{{ max(3, $v / $max * 100) }}%"></span>@endforeach
                                </div>
                                <small>{{ \Illuminate\Support\Str::before($t['label'], ' ') }}</small>
                            </div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        @endif

        @isset($lists['attempts'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest test submissions</h3>
                    <div class="card-actions"><a href="{{ route('admin.attempts.index') }}" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        @forelse ($lists['attempts'] as $at)
                            <tr>
                                <td class="text-nowrap"><a href="{{ route('admin.attempts.show', $at) }}" class="fw-medium text-reset">{{ $at->user?->name ?? $at->guest_name ?? 'Candidate' }}</a><div class="small text-secondary"><code>{{ $at->attempt_code }}</code></div></td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($at->exam?->title, 40) }}</td>
                                <td><span class="badge {{ $at->status === 'submitted' ? 'bg-orange-lt' : 'bg-green-lt' }}">{{ $at->status === 'submitted' ? 'To mark' : 'Marked' }}</span></td>
                                <td class="text-secondary small text-nowrap">{{ dhaka_time($at->submitted_at ?? $at->created_at) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-secondary text-center py-4">No submissions yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset

        @isset($lists['enrollments'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest enrollments</h3>
                    <div class="card-actions"><a href="{{ route('admin.enrollments.index') }}" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        @forelse ($lists['enrollments'] as $e)
                            <tr>
                                <td class="text-nowrap"><a href="{{ route('admin.enrollments.show', $e) }}" class="fw-medium text-reset">{{ $e->user?->name }}</a><div class="small text-secondary text-nowrap"><code>{{ $e->enrollment_no }}</code></div></td>
                                <td class="text-secondary">{{ \Illuminate\Support\Str::limit($e->course?->title, 40) }}</td>
                                <td class="text-nowrap text-end">{{ money($e->amount) }}</td>
                                <td><span class="badge {{ status_badge($e->status) }}">{{ $e->statusLabel() }}</span></td>
                                <td class="text-secondary small text-nowrap">{{ dhaka_time($e->created_at) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-secondary text-center py-4">No enrollments yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset

        @isset($lists['orders'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Latest book orders</h3>
                    <div class="card-actions"><a href="{{ route('admin.orders.index') }}" class="btn btn-sm btn-outline-secondary">View all</a></div>
                </div>
                <div class="table-responsive">
                    <table class="table card-table table-vcenter">
                        <tbody>
                        @forelse ($lists['orders'] as $o)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $o) }}" class="fw-medium text-reset"><code>{{ $o->order_no }}</code></a><div class="small text-secondary">{{ $o->name }}, {{ $o->phone }}</div></td>
                                <td class="text-nowrap text-end">{{ money($o->total) }}</td>
                                <td><span class="badge {{ status_badge($o->payment_status) }}">{{ $o->paymentLabel() }}</span></td>
                                <td><span class="badge {{ status_badge($o->status) }}">{{ $o->statusLabel() }}</span></td>
                                <td class="text-secondary small text-nowrap">{{ dhaka_time($o->created_at) }}</td>
                            </tr>
                        @empty
                            <tr><td class="text-secondary text-center py-4">No orders yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset
    </div>

    <div class="col-lg-4">
        @isset($lists['live'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Upcoming live classes</h3>
                    <div class="card-actions"><a href="{{ route('admin.resource.index', 'lessons') }}" class="btn btn-sm btn-outline-secondary">Lessons</a></div>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($lists['live'] as $l)
                        <a href="{{ route('admin.resource.edit', ['lessons', $l->id]) }}" class="list-group-item list-group-item-action d-flex gap-3 align-items-center">
                            <span class="dash-date"><b>{{ dhaka_time($l->live_at, 'd') }}</b>{{ dhaka_time($l->live_at, 'M') }}</span>
                            <span class="min-w-0"><strong class="small d-block text-truncate">{{ $l->title }}</strong><span class="small text-secondary d-block text-truncate">{{ dhaka_time($l->live_at, 'D, h:i A') }} · {{ $l->module?->course?->title }}</span></span>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary small">No live classes scheduled.</div>
                    @endforelse
                </div>
            </div>
        @endisset

        @isset($lists['exams'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">My exams</h3>
                    <div class="card-actions"><a href="{{ route('admin.exams.index') }}" class="btn btn-sm btn-outline-secondary">All exams</a></div>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($lists['exams'] as $x)
                        <a href="{{ route('admin.exams.edit', $x) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                            <span class="small text-truncate">{{ $x->title }}</span>
                            <span class="badge bg-secondary-lt">{{ $x->attempts_count }} attempts</span>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary small">No exams yet.</div>
                    @endforelse
                </div>
            </div>
        @endisset
        @if ($topCourses->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Top courses</h3></div>
                <div class="list-group list-group-flush">
                    @php $topMax = max(1, $topCourses->max('enrollments_count')); @endphp
                    @foreach ($topCourses as $c)
                        <div class="list-group-item">
                            <div class="d-flex justify-content-between small mb-1"><span class="text-truncate me-2">{{ $c->title }}</span><strong>{{ $c->enrollments_count }}</strong></div>
                            <div class="bar"><span style="width:{{ $c->enrollments_count / $topMax * 100 }}%"></span></div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @isset($lists['lowStock'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Low stock</h3>
                    <div class="card-actions"><a href="{{ route('admin.stock.index') }}" class="btn btn-sm btn-outline-secondary">Stock</a></div>
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($lists['lowStock'] as $b)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <span class="text-truncate me-2 small">{{ $b->title }}</span>
                            <span class="badge {{ $b->stock <= 0 ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ $b->stock <= 0 ? 'Out' : $b->stock.' left' }}</span>
                        </div>
                    @empty
                        <div class="list-group-item text-secondary small">All books are well stocked.</div>
                    @endforelse
                </div>
            </div>
        @endisset

        @isset($lists['inquiries'])
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Recent inquiries</h3></div>
                <div class="list-group list-group-flush">
                    @forelse ($lists['inquiries'] as $i)
                        <a href="{{ route('admin.resource.edit', ['inquiries', $i->id]) }}" class="list-group-item list-group-item-action">
                            <div class="d-flex justify-content-between"><strong class="small">{{ $i->name }}</strong><span class="badge {{ status_badge($i->status) }}">{{ $i->status }}</span></div>
                            <div class="small text-secondary text-truncate">{{ $i->departmentLabel() }}: {{ $i->subject ?: \Illuminate\Support\Str::limit($i->message, 50) }}</div>
                        </a>
                    @empty
                        <div class="list-group-item text-secondary small">No inquiries yet.</div>
                    @endforelse
                </div>
            </div>
        @endisset

        @if ($topQr->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title">Most scanned QR codes</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($topQr as $q)
                        <div class="list-group-item d-flex justify-content-between small"><span class="text-truncate me-2">{{ $q->title }}</span><strong>{{ $q->scan_count }}</strong></div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
