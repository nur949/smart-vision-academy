@extends('layouts.admin')
@section('title', 'OSCE examiner desk')
@section('pretitle', 'Exams')
@section('actions')
    <a href="{{ route('admin.resource.index', 'osce-attempts') }}" class="btn btn-outline-secondary">{!! icon('list') !!} All attempts</a>
@endsection

@section('content')
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Start a circuit for a candidate</h3></div>
            <div class="card-body border-bottom">
                <form method="GET" class="d-flex gap-2" role="search">
                    <input name="q" class="form-control" value="{{ $q }}" placeholder="Student name, mobile or email" aria-label="Find a student" style="font-size:16px">
                    <button class="btn btn-outline-secondary">Find</button>
                </form>
            </div>
            @if ($q !== '')
                <form method="POST" action="{{ route('admin.osce.examine.start') }}">
                    @csrf
                    <div class="card-body">
                        @if ($candidates->isEmpty())
                            <p class="text-secondary mb-0">No active student matches "{{ $q }}".</p>
                        @else
                            <div class="form-label">Candidate</div>
                            <div class="list-group mb-3">
                                @foreach ($candidates as $c)
                                    <label class="list-group-item d-flex gap-3 align-items-center" style="min-height:48px">
                                        <input class="form-check-input m-0" type="radio" name="user_id" value="{{ $c->id }}" @checked((int) old('user_id') === $c->id || $candidates->count() === 1) required>
                                        <span class="text-truncate"><strong>{{ $c->name }}</strong> <span class="text-secondary small">{{ $c->phone }}@if ($c->email) · {{ $c->email }}@endif</span></span>
                                    </label>
                                @endforeach
                            </div>
                            <label class="form-label" for="osce-exam">Circuit</label>
                            <select id="osce-exam" name="osce_exam_id" class="form-select mb-3" required style="font-size:16px">
                                @foreach ($exams as $e)
                                    <option value="{{ $e->id }}" @selected((int) old('osce_exam_id') === $e->id)>{{ $e->title }} ({{ $e->stations_count }} stations, {{ $e->mode }})</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary w-100" style="min-height:44px">Start and open the station screen</button>
                            <div class="form-hint mt-2">The candidate's reading time starts as soon as you press start. Use a tablet in landscape for the best view.</div>
                        @endif
                    </div>
                </form>
            @else
                <div class="card-body text-secondary">Find the student first, then choose the circuit. Stations come from Study tools &gt; OSCE checklists; circuits from Exams &gt; OSCE circuits.</div>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Open now</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($open as $a)
                    <a href="{{ route('admin.osce.run', $a->code) }}" class="list-group-item list-group-item-action" style="min-height:48px">
                        <strong>{{ $a->user?->name }}</strong> <span class="text-secondary small">{{ $a->user?->phone }}</span>
                        <div class="small text-secondary">{{ $a->exam?->title }} · station {{ $a->current_position }} · started {{ dhaka_time($a->started_at) }}</div>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">No circuit in progress.</div>
                @endforelse
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Marked by you recently</h3></div>
            <div class="list-group list-group-flush">
                @forelse ($recent as $a)
                    <a href="{{ route('admin.osce.attempt', $a->id) }}" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                        <span class="text-truncate"><strong>{{ $a->user?->name }}</strong><span class="d-block small text-secondary text-truncate">{{ $a->exam?->title }} · {{ dhaka_time($a->completed_at) }}</span></span>
                        <span class="badge {{ $a->passed ? 'bg-green-lt' : 'bg-red-lt' }} align-self-center">{{ rtrim(rtrim(number_format($a->percentage, 2), '0'), '.') }}%</span>
                    </a>
                @empty
                    <div class="list-group-item text-secondary">Nothing marked yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
