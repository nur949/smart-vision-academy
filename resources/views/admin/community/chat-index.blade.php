@extends('layouts.admin')
@section('title', 'Class chat replay')
@section('pretitle', 'Community')
@section('actions')
    <a href="{{ route('admin.resource.index', 'lesson-chat-messages') }}" class="btn btn-outline-secondary">{!! icon('message') !!} All chat messages</a>
@endsection

@section('content')
<div class="card">
    <div class="card-body border-bottom py-3">
        <p class="text-secondary mb-2">Live lessons and recorded classes. Students chat during a live lesson automatically; for a class taken on Zoom or YouTube, import the chat export so it shows under the recording.</p>
        <form method="GET" class="d-flex gap-2" style="max-width:420px"><input name="q" class="form-control" value="{{ request('q') }}" placeholder="Lesson title"><button class="btn btn-outline-secondary">Search</button></form>
    </div>
    <div class="table-responsive">
        <table class="table card-table table-vcenter">
            <thead><tr><th>Lesson</th><th>Course</th><th>Live at</th><th class="text-end">Chat messages</th><th></th></tr></thead>
            <tbody>
            @forelse ($lessons as $l)
                <tr>
                    <td><a href="{{ route('admin.community.chat.form', $l->id) }}" class="text-reset fw-medium">{{ $l->title }}</a></td>
                    <td class="text-secondary">{{ $l->module?->course?->title ?? '-' }}</td>
                    <td class="text-secondary small text-nowrap">{{ $l->live_at ? dhaka_time($l->live_at) : '-' }}</td>
                    <td class="text-end">{{ $counts[$l->id] ?? 0 }}</td>
                    <td class="text-end"><a href="{{ route('admin.community.chat.form', $l->id) }}" class="btn btn-sm btn-outline-primary">{!! icon('upload') !!} Import or review</a></td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">No live or recorded lessons yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($lessons->hasPages())<div class="card-footer">{{ $lessons->links() }}</div>@endif
</div>
@endsection
