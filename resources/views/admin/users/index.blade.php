@extends('layouts.admin')
@section('title', 'Staff and roles')
@section('pretitle', 'Governance')
@section('actions')
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">{!! icon('plus') !!} Add staff</a>
@endsection

@section('content')
<div class="card mb-3">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Name</th><th>Role</th><th>Email</th><th>2-step</th><th>Status</th><th>Last sign in</th><th class="w-1"></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                <tr>
                    <td class="fw-medium">{{ $u->name }}<div class="small text-secondary">{{ $u->designation }}</div></td>
                    <td><span class="badge bg-teal-lt">{{ $u->roleLabel() }}</span></td>
                    <td class="small">{{ $u->email }}<div class="text-secondary">{{ $u->phone }}</div></td>
                    <td>@if ($u->hasTwoFactor())<span class="text-green">{!! icon('shield-check') !!}</span>@else<span class="text-secondary small">Off</span>@endif</td>
                    <td><span class="badge {{ status_badge($u->status) }}">{{ $u->status }}</span></td>
                    <td class="small text-secondary">{{ $u->last_login_at ? dhaka_time($u->last_login_at) : 'Never' }}</td>
                    <td class="text-nowrap">
                        <div class="btn-list flex-nowrap">
                            <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @include('admin.partials.impersonate-button', ['target' => $u, 'size' => 'btn-sm'])
                            @unless ($u->isSuperAdmin())
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" data-confirm="Delete {{ $u->name }}?">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger btn-icon">{!! icon('trash') !!}</button>
                                </form>
                            @endunless
                        </div>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<form method="POST" action="{{ route('admin.users.matrix') }}" class="card">
    @csrf
    <div class="card-header">
        <h3 class="card-title">Role permissions</h3>
        <div class="card-actions text-secondary small">Super Admin always has every permission.</div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table matrix">
            <thead>
            <tr>
                <th>Permission</th>
                @foreach ($roles as $key => $label)
                    @unless ($key === 'super_admin')<th>{{ $label }}</th>@endunless
                @endforeach
            </tr>
            </thead>
            <tbody>
            @foreach ($permissions as $perm => $label)
                <tr>
                    <td>{{ $label }}</td>
                    @foreach ($roles as $key => $rl)
                        @unless ($key === 'super_admin')
                            <td><input type="checkbox" class="form-check-input" name="grants[{{ $key }}][]" value="{{ $perm }}" @checked(in_array($perm, $grants[$key] ?? [], true)) @disabled(in_array($perm, ['users', 'backups', 'activity'], true))></td>
                        @endunless
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex align-items-center">
        <span class="text-secondary small">Users and roles, backups and activity logs stay with the Super Admin.</span>
        <button class="btn btn-primary ms-auto">{!! icon('check') !!} Save permissions</button>
    </div>
</form>
@endsection
