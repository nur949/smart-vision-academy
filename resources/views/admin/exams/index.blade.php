@extends('layouts.admin')
@section('title', 'Exams and model tests')
@section('pretitle', 'Examination')
@section('actions')
    <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="btn btn-outline-secondary">{!! icon('download') !!} Export</a>
    <a href="{{ route('admin.questions.import') }}" class="btn btn-outline-secondary">{!! icon('upload') !!} Import questions</a>
    <a href="{{ route('admin.exams.create') }}" class="btn btn-primary">{!! icon('plus') !!} New exam</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form class="d-flex flex-wrap gap-2 align-items-center" method="GET">
            <div class="input-icon" style="min-width:260px"><span class="input-icon-addon">{!! icon('search') !!}</span><input type="text" class="form-control" name="q" value="{{ request('q') }}" placeholder="Search exams"></div>
            <div class="filter-chips">
                <a href="{{ request()->fullUrlWithQuery(['access' => null]) }}" class="btn {{ request('access') ? '' : 'active' }}">All</a>
                @foreach (\App\Models\Exam::ACCESS as $k => $l)<a href="{{ request()->fullUrlWithQuery(['access' => $k]) }}" class="btn {{ request('access') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Exam</th><th>Type</th><th>Access</th><th>Questions</th><th>Duration</th><th>Attempts</th><th>Status</th><th>Result</th><th class="w-1"></th></tr></thead>
            <tbody>
            @forelse ($exams as $x)
                <tr>
                    <td><a href="{{ route('admin.exams.edit', $x) }}" class="fw-medium text-reset">{{ $x->title }}</a><div class="small text-secondary">{{ $x->course?->title }}</div></td>
                    <td><span class="badge bg-secondary-lt">{{ \App\Models\Exam::TYPES[$x->type] }}</span> <span class="badge bg-azure-lt">{{ $x->categoryLabel() }}</span></td>
                    <td class="small">{{ \App\Models\Exam::ACCESS[$x->access] }}</td>
                    <td><span class="badge {{ $x->questions_count ? 'bg-teal-lt' : 'bg-red-lt' }}">{{ $x->questions_count }}</span></td>
                    <td class="small">{{ $x->duration_minutes }} min</td>
                    <td>{{ $x->attempts_count }}</td>
                    <td><span class="badge {{ ['Live' => 'bg-green-lt', 'Upcoming' => 'bg-blue-lt', 'Ended' => 'bg-secondary-lt', 'Inactive' => 'bg-red-lt'][$x->statusLabel()] }}">{{ $x->statusLabel() }}</span></td>
                    <td class="small">{{ $x->result_mode === 'instant' ? 'Instant' : ($x->result_published_at ? 'Published' : 'Not published') }}</td>
                    <td class="text-nowrap">
                        <div class="btn-list flex-nowrap">
                            <a href="{{ route('admin.exams.questions', $x) }}" class="btn btn-sm btn-outline-secondary">Questions</a>
                            <a href="{{ route('admin.exams.results', $x) }}" class="btn btn-sm btn-outline-secondary">Results</a>
                            <a href="{{ route('exams.show', $x->slug) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Open">{!! icon('eye') !!}</a>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-secondary py-5">No exams yet. <a href="{{ route('admin.exams.create') }}">Create the first one</a>.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($exams->hasPages())<div class="card-footer">{{ $exams->links() }}</div>@endif
</div>
@endsection
