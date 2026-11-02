@extends('layouts.admin')
@section('title', 'Teachers')
@section('pretitle', 'Teachers')
@section('actions')
    <a href="{{ route('teach.dashboard') }}" class="btn btn-outline-secondary">{!! icon('monitor') !!} Teacher panel</a>
    <a href="{{ route('admin.teachers.create') }}" class="btn btn-primary">{!! icon('plus') !!} Invite a teacher</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:280px" placeholder="Name, mobile or email" aria-label="Search teachers">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
    </div>
    <table class="table card-table table-vcenter">
        <thead><tr><th>Teacher</th><th>Contact</th><th class="text-end">Courses</th><th class="text-end">Active students</th><th>Last sign-in</th><th>Status</th><th class="w-1"></th></tr></thead>
        <tbody>
        @forelse ($teachers as $t)
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        @if ($t->avatar)<span class="avatar avatar-sm" style="background-image:url({{ media($t->avatar) }})"></span>@else<span class="avatar avatar-sm">{{ initials($t->name) }}</span>@endif
                        <div><div class="fw-medium">{{ $t->name }}</div><div class="small text-secondary">{{ $t->designation }}</div></div>
                    </div>
                </td>
                <td class="small">{{ $t->phone }}<div class="text-secondary text-break">{{ $t->email }}</div></td>
                <td class="text-end"><a href="{{ route('admin.resource.index', ['courses', 'f_instructor_id' => $t->id]) }}">{{ $t->courses_count }}</a></td>
                <td class="text-end">{{ $students[$t->id] ?? 0 }}</td>
                <td class="small text-secondary text-nowrap">{{ $t->last_login_at ? dhaka_time($t->last_login_at) : 'Not yet' }}</td>
                <td><span class="badge {{ status_badge($t->status) }}">{{ ucfirst($t->status) }}</span></td>
                <td class="text-nowrap">
                    <div class="btn-list flex-nowrap">
                        @unless ($t->last_login_at)
                            <form method="POST" action="{{ route('admin.teachers.resend', $t) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Send link again</button></form>
                        @endunless
                        <a href="{{ route('admin.users.edit', $t) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit account" aria-label="Edit account">{!! icon('edit') !!}</a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-secondary py-5">No teachers yet. <a href="{{ route('admin.teachers.create') }}">Invite the first one</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($teachers->hasPages())<div class="card-footer">{{ $teachers->links() }}</div>@endif
</div>
<p class="small text-secondary mt-2">Teachers use the Instructor role. What the role can open is set under Staff and roles.</p>
@endsection
