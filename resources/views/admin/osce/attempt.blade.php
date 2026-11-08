@extends('layouts.admin')
@section('title', 'OSCE attempt '.$attempt->code)
@section('pretitle', 'Exams')
@section('actions')
    @if ($attempt->isOpen() && $attempt->isRunBy(auth()->user()))
        <a href="{{ route('admin.osce.run', $attempt->code) }}" class="btn btn-primary">Open station screen</a>
    @endif
    <a href="{{ route('admin.resource.index', 'osce-attempts') }}" class="btn btn-outline-secondary">All attempts</a>
@endsection

@php
    $pct = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $markLabel = ['done' => 'Done', 'partial' => 'Partly', 'not' => 'Not done'];
@endphp

@section('content')
<div class="row row-cards mb-3">
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="text-secondary small">Candidate</div>
        <div class="fw-bold text-truncate">{{ $attempt->user?->name }}</div>
        <div class="small text-secondary text-truncate">{{ $attempt->user?->phone }}</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="text-secondary small">Circuit</div>
        <div class="fw-bold text-truncate">{{ $attempt->exam?->title }}</div>
        <div class="small text-secondary">{{ ucfirst($attempt->mode) }}@if ($attempt->examiner) · {{ $attempt->examiner->name }}@endif</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="text-secondary small">Score</div>
        <div class="fw-bold">{{ $pct($attempt->score) }} / {{ $pct($attempt->total) }} ({{ $pct($attempt->percentage) }}%)</div>
        <div class="small text-secondary">{{ $attempt->stations_passed }} of {{ $attempt->stations->count() }} stations passed</div>
    </div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card card-sm"><div class="card-body">
        <div class="text-secondary small">Result</div>
        @if ($attempt->isOpen())
            <span class="badge bg-yellow-lt">In progress, station {{ $attempt->current_position }}</span>
        @else
            <span class="badge {{ $attempt->passed ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $attempt->passed ? 'Pass' : 'Not passed' }}</span>
            <div class="small text-secondary mt-1">Pass mark {{ $attempt->exam?->pass_percent ?? 60 }}% · {{ dhaka_time($attempt->completed_at) }}</div>
        @endif
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">By station type</h3></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>Type</th><th class="text-end">Score</th><th class="text-end">%</th></tr></thead>
                    <tbody>
                    @foreach ($types as $t)
                        <tr><td>{{ $t['label'] }}</td><td class="text-end">{{ $pct($t['score']) }}/{{ $pct($t['total']) }}</td><td class="text-end">{{ $pct($t['percentage']) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        @foreach ($attempt->stations as $s)
            <div class="card mb-3">
                <div class="card-header">
                    <h3 class="card-title">{{ $s->position }}. {{ $s->snap('title') }} <span class="text-secondary small ms-1">{{ $s->typeLabel() }}</span></h3>
                    <div class="card-actions">
                        @if ($s->isScored())
                            <span class="badge {{ $s->passed ? 'bg-green-lt' : 'bg-red-lt' }}">{{ $pct($s->score) }}/{{ $pct($s->total) }} · {{ $pct($s->percentage) }}%</span>
                        @else
                            <span class="badge bg-secondary-lt">{{ ucfirst($s->phase) }}</span>
                        @endif
                    </div>
                </div>
                <div class="card-body py-2 small text-secondary">
                    @if ($s->phase === 'missed')Not attempted.@elseif ($s->timed_out)Station time ran out.@elseif ($s->finished_at)Finished early.@endif
                    @if ($s->global_rating) Global rating {{ $s->global_rating }} of {{ $s->snap('rating_max') }}.@endif
                    @if ($s->started_at) Started {{ dhaka_time($s->started_at, 'h:i:s A') }}@if ($s->finished_at), ended {{ dhaka_time($s->finished_at, 'h:i:s A') }}@endif.@endif
                </div>
                @if ($s->comment)<div class="card-body py-2 border-top" style="white-space:pre-line">{{ $s->comment }}</div>@endif
                @if ($s->isScored())
                    <div class="table-responsive">
                        <table class="table card-table table-sm">
                            <tbody>
                            @foreach ($s->items() as $i => $item)
                                @php $m = $s->markFor($i) ?? 'not'; @endphp
                                <tr>
                                    <td class="w-1 text-secondary">{{ $i + 1 }}</td>
                                    <td>{{ $item['label'] }}</td>
                                    <td class="text-end text-nowrap {{ $m === 'done' ? 'text-green' : ($m === 'partial' ? 'text-yellow' : 'text-red') }}">{{ $markLabel[$m] ?? 'Not done' }}</td>
                                    <td class="text-end text-secondary text-nowrap">{{ $pct($item['marks'] * (\App\Models\OsceAttemptStation::MARKS[$m] ?? 0)) }}/{{ $pct($item['marks']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
@endsection
