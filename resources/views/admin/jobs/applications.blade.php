@extends('layouts.admin')
@section('title', 'Own vacancy applicants')
@section('pretitle', 'Jobs & Recruitment')

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex flex-wrap gap-2">
            <input name="q" class="form-control" style="max-width:260px" value="{{ request('q') }}" placeholder="Reference, name or phone">
            <select name="job" class="form-select" style="max-width:280px">
                <option value="">All own vacancies</option>
                @foreach ($jobs as $j)<option value="{{ $j->id }}" @selected($jobId === $j->id)>{{ $j->title }}</option>@endforeach
            </select>
            <select name="status" class="form-select" style="max-width:200px">
                <option value="">Any status</option>
                @foreach (\App\Models\JobApplication::STATUSES as $k => $l)@continue($k === 'draft')<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach
            </select>
            <button class="btn btn-outline-secondary">Filter</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Reference</th><th>Applicant</th><th>Vacancy</th><th>Qualification</th><th class="text-end">Experience</th><th>Submitted</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($applications as $a)
                <tr>
                    <td><a href="{{ route('admin.job-applications.show', $a) }}"><code>{{ $a->reference }}</code></a></td>
                    <td>{{ $a->full_name }}<div class="small text-secondary">{{ $a->phone }}</div></td>
                    <td>{{ $a->job?->title }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit($a->qualification, 50) }}</td>
                    <td class="text-end">{{ $a->experience_years !== null ? rtrim(rtrim((string) $a->experience_years, '0'), '.').' y' : '-' }}</td>
                    <td class="small">{{ dhaka_time($a->submitted_at) }}</td>
                    <td><span class="badge {{ status_badge($a->status) }}">{{ \App\Models\JobApplication::STATUSES[$a->status] ?? $a->status }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-secondary py-5">No applications yet. Mark a job listing as a Smart Vision Academy vacancy to accept applications.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $applications->links() }}</div>
</div>
@endsection
