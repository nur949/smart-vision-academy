@extends('layouts.admin')
@section('title', 'Marking and results')
@section('pretitle', 'Examination')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <div class="filter-chips mb-3">
            <a href="{{ request()->fullUrlWithQuery(['status' => null]) }}" class="btn {{ request('status') ? '' : 'active' }}">All submitted</a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 'submitted']) }}" class="btn {{ request('status') === 'submitted' ? 'active' : '' }}">Waiting for marks <span class="opacity-75">{{ $pending }}</span></a>
            <a href="{{ request()->fullUrlWithQuery(['status' => 'marked']) }}" class="btn {{ request('status') === 'marked' ? 'active' : '' }}">Marked</a>
        </div>
        <form class="d-flex flex-wrap gap-2" method="GET">
            @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
            <input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Attempt ID, name, mobile" style="max-width:260px">
            <select name="exam" class="form-select w-auto" data-autosubmit><option value="">All exams</option>@foreach ($exams as $id => $t)<option value="{{ $id }}" @selected(request('exam') == $id)>{{ \Illuminate\Support\Str::limit($t, 50) }}</option>@endforeach</select>
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter table-hover">
            <thead><tr><th>Attempt</th><th>Candidate</th><th>Exam</th><th>Marks</th><th>Merit</th><th>Status</th><th>Submitted</th><th></th></tr></thead>
            <tbody>
            @forelse ($attempts as $a)
                <tr>
                    <td><code>{{ $a->attempt_code }}</code></td>
                    <td>{{ $a->candidateName() }}<div class="small text-secondary">{{ $a->candidatePhone() }}</div></td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($a->exam?->title, 45) }}</td>
                    <td><strong>{{ (float) $a->final_marks }}</strong>/{{ (float) $a->total_marks }}</td>
                    <td>{{ $a->merit_position ?? '-' }}</td>
                    <td><span class="badge {{ status_badge($a->status) }}">{{ \App\Models\ExamAttempt::STATUSES[$a->status] }}</span></td>
                    <td class="small text-secondary">{{ dhaka_time($a->submitted_at) }}</td>
                    <td><a href="{{ route('admin.attempts.show', $a) }}" class="btn btn-sm {{ $a->status === 'submitted' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ $a->status === 'submitted' ? 'Mark' : 'View' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-secondary py-5">No attempts.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($attempts->hasPages())<div class="card-footer">{{ $attempts->links() }}</div>@endif
</div>
@endsection
