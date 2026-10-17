@extends('layouts.admin')
@section('title', 'Backups')
@section('pretitle', 'Governance')

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Saved backups</h3><div class="card-actions small text-secondary">Stored outside the website folder in storage/app/backups</div></div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th>File</th><th>Type</th><th>Size</th><th>Made by</th><th>Created</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($backups as $b)
                        <tr>
                            <td class="small font-monospace">{{ $b->filename }} @if ($b->restored_at)<div class="text-green">Restored {{ dhaka_time($b->restored_at) }}</div>@endif</td>
                            <td><span class="badge bg-secondary-lt">{{ $b->type }}</span> <span class="small text-secondary">{{ $b->trigger }}</span></td>
                            <td class="small">{{ format_bytes($b->size) }}</td>
                            <td class="small">{{ $b->user?->name ?? 'Scheduler' }}</td>
                            <td class="small text-secondary">{{ dhaka_time($b->created_at) }}</td>
                            <td class="text-nowrap">
                                <div class="btn-list flex-nowrap">
                                    <a href="{{ route('admin.backups.download', $b) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="Download">{!! icon('download') !!}</a>
                                    <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#restore-{{ $b->id }}">Restore</button>
                                    <form method="POST" action="{{ route('admin.backups.destroy', $b) }}" data-confirm="Delete this backup file?">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger btn-icon">{!! icon('trash') !!}</button></form>
                                </div>
                                <div class="modal fade" id="restore-{{ $b->id }}" tabindex="-1">
                                    <div class="modal-dialog"><form method="POST" action="{{ route('admin.backups.restore', $b) }}" class="modal-content">@csrf
                                        <div class="modal-header"><h5 class="modal-title">Restore {{ $b->filename }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                        <div class="modal-body text-wrap">
                                            <div class="alert alert-danger">This replaces the live database with the backup. Anything entered after {{ dhaka_time($b->created_at) }} will be lost. A safety copy of the current data is saved first.</div>
                                            @if (in_array($b->type, ['files', 'full']))<label class="form-check mb-3"><input type="checkbox" class="form-check-input" name="with_files" value="1"><span class="form-check-label">Also restore uploaded files</span></label>@endif
                                            <label class="form-label">Type RESTORE to confirm</label><input class="form-control mb-3" name="confirm" required autocomplete="off">
                                            <label class="form-label">Your password</label><input type="password" class="form-control" name="current_password" required>
                                        </div>
                                        <div class="modal-footer"><button class="btn btn-danger">Restore now</button></div>
                                    </form></div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">No backups yet. Create the first one.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form method="POST" action="{{ route('admin.backups.store') }}" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">Create a backup now</h3></div>
            <div class="card-body">
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="database" checked><span class="form-check-label">Database only (fast)</span></label>
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="files"><span class="form-check-label">Uploaded files only</span></label>
                <label class="form-check"><input type="radio" class="form-check-input" name="type" value="full"><span class="form-check-label">Full (database and files)</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center">{!! icon('database') !!} Create backup</button></div>
        </form>
        <div class="card">
            <div class="card-body small">
                <div class="form-section-title">Automatic schedule</div>
                <p>Daily database backup at 02:30 and weekly full backup on Friday at 03:00 (Dhaka time). The newest {{ setting('backup_keep_daily', 7) }} automatic backups are kept. Change the count under Settings, Backups.</p>
                <p class="mb-0 text-secondary">Requires one cPanel cron job: <code>* * * * * php ~/smartvision/artisan schedule:run</code>. Download a copy off the server every week. Full restore steps are in <code>docs/BACKUP_AND_RESTORE.md</code>.</p>
                @if ($free)<p class="mt-2 mb-0 text-secondary">Free disk space: {{ format_bytes($free) }}</p>@endif
            </div>
        </div>
    </div>
</div>
@endsection
