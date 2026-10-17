@extends('layouts.admin')
@section('title', 'Results and merit list')
@section('pretitle', $exam->title)
@section('actions')
    <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-outline-secondary">{!! icon('settings') !!} Settings</a>
    <a href="{{ route('admin.exams.results', [$exam, 'recalc' => 1]) }}" class="btn btn-outline-secondary">{!! icon('refresh') !!} Recalculate merit</a>
    <div class="dropdown">
        <button class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">{!! icon('download') !!} Export</button>
        <div class="dropdown-menu dropdown-menu-end">
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}">Excel (.xlsx)</a>
            <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}">CSV</a>
        </div>
    </div>
    <form method="POST" action="{{ route('admin.exams.publish', $exam) }}" @if (! $exam->result_published_at && $stats['pending']) data-confirm="{{ $stats['pending'] }} written attempts are not marked yet. Publish anyway?" @endif>@csrf
        @if ($exam->result_published_at)
            <input type="hidden" name="publish" value="0">
            <button class="btn btn-outline-danger">Hide results</button>
        @else
            <input type="hidden" name="publish" value="1"><input type="hidden" name="force" value="1">
            <button class="btn btn-primary">{!! icon('send') !!} Publish results and merit</button>
        @endif
    </form>
@endsection

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.exams.paper', $exam) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-7">
                <label class="form-label mb-1">Import paper / offline exam marks</label>
                <input type="file" name="file" class="form-control" accept=".csv,.txt,.xlsx" required>
                <div class="form-text">CSV or Excel with columns: mobile, name, marks. Marks are out of {{ num($exam->totalMarks()) }}. Imported marks join the combined merit list; without a time, they rank after timed attempts on a tie.</div>
            </div>
            <div class="col-md-3"><button class="btn btn-outline-primary">{!! icon('upload') !!} Import marks</button></div>
        </form>
    </div>
</div>
<div class="row row-cards mb-3">
    @foreach ([['Candidates', $stats['count'], 'users'], ['Average marks', $stats['avg'], 'chart'], ['Highest', $stats['top'], 'trophy'], ['Passed', $stats['pass'], 'check-circle'], ['Waiting for marks', $stats['pending'], 'pen']] as [$l, $val, $ic])
        <div class="col-6 col-md">
            <div class="card stat-card"><div class="card-body d-flex gap-3 align-items-center"><span class="stat-icon">{!! icon($ic) !!}</span><div><div class="kpi-value">{{ $val }}</div><div class="small text-secondary">{{ $l }}</div></div></div></div>
        </div>
    @endforeach
</div>

<div class="alert {{ $exam->resultsReleased() ? 'alert-success' : 'alert-warning' }}">
    @if ($exam->result_mode === 'instant')
        Results show to candidates right after submitting{{ $exam->hasWritten() ? ' (written parts after marking)' : '' }}.
    @elseif ($exam->result_published_at)
        Results were published on {{ dhaka_time($exam->result_published_at) }}.
    @else
        Results are hidden until you publish them.
    @endif
    Ranking: final marks, then fewer wrong answers, then shorter time. You can adjust positions below after review.
</div>

<form method="POST" action="{{ route('admin.exams.merit', $exam) }}" class="card">
    @csrf
    @if ($batches->isNotEmpty())
        <div class="card-body border-bottom py-2">
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['batch' => null]) }}" class="btn {{ request('batch') ? '' : 'active' }}">All batches</a>
                @foreach ($batches as $id => $n)<a href="{{ request()->fullUrlWithQuery(['batch' => $id]) }}" class="btn {{ request('batch') == $id ? 'active' : '' }}">{{ $n }}</a>@endforeach
            </div>
        </div>
    @endif
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th class="w-1">Merit</th><th>Candidate</th><th>Attempt</th><th>Correct</th><th>Wrong</th><th>Skipped</th><th>Negative</th><th>Written</th><th>Final</th><th>%</th><th>Time</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse ($attempts as $a)
                <tr>
                    <td><input type="number" class="form-control form-control-sm" style="width:70px" name="merit[{{ $a->id }}]" value="{{ $a->merit_position }}"></td>
                    <td><div class="fw-medium">{{ $a->candidateName() }}</div><div class="small text-secondary">{{ $a->candidatePhone() }} @unless ($a->user_id)<span class="badge bg-secondary-lt">Guest</span>@endunless</div></td>
                    <td><code class="small">{{ $a->attempt_code }}</code></td>
                    <td class="text-green">{{ $a->correct }}</td>
                    <td class="text-red">{{ $a->wrong }}</td>
                    <td>{{ $a->unanswered }}</td>
                    <td>-{{ (float) $a->negative_marks }}</td>
                    <td>{{ (float) $a->written_marks }}</td>
                    <td><strong>{{ (float) $a->final_marks }}</strong><span class="text-secondary">/{{ (float) $a->total_marks }}</span></td>
                    <td>{{ (float) $a->percentage }}</td>
                    <td class="small text-nowrap">{{ $a->durationLabel() }}</td>
                    <td><span class="badge {{ status_badge($a->status) }}">{{ \App\Models\ExamAttempt::STATUSES[$a->status] }}</span>@if ($a->passed !== null)<span class="badge {{ $a->passed ? 'bg-green-lt' : 'bg-red-lt' }} ms-1">{{ $a->passed ? 'Pass' : 'Fail' }}</span>@endif</td>
                    <td><a href="{{ route('admin.attempts.show', $a) }}" class="btn btn-sm {{ $a->status === 'submitted' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $a->status === 'submitted' ? 'Mark' : 'View' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="13" class="text-center text-secondary py-5">No submitted attempts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($attempts->isNotEmpty())
        <div class="card-footer"><button class="btn btn-outline-primary">{!! icon('check') !!} Save merit positions</button></div>
    @endif
</form>
@endsection
