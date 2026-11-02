@extends('layouts.admin')
@section('title', $lesson->title)
@section('pretitle', 'Class chat replay')
@section('actions')
    <a href="{{ route('admin.community.chat.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} All lessons</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Messages ({{ $messages->total() }})</h3>
                <div class="card-actions text-secondary small">Imported: {{ $counts['import'] ?? 0 }} · Sent in class: {{ $counts['live'] ?? 0 }}</div>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th class="w-1">Time</th><th>From</th><th>Message</th><th class="w-1"></th></tr></thead>
                    <tbody>
                    @forelse ($messages as $m)
                        <tr class="{{ $m->is_hidden ? 'opacity-50' : '' }}">
                            <td class="text-secondary small text-nowrap">{{ $m->stamp() }}</td>
                            <td class="text-nowrap">{{ $m->name }}</td>
                            <td style="min-width:220px">{{ $m->body }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.community.chat.hide', [$lesson->id, $m->id]) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $m->is_hidden ? 'Show' : 'Hide' }}</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-5">No chat saved for this lesson yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($messages->hasPages())<div class="card-footer">{{ $messages->links() }}</div>@endif
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('admin.community.chat.import', $lesson->id) }}" enctype="multipart/form-data" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">Import a chat export</h3></div>
            <div class="card-body">
                <p class="text-secondary small">Zoom: open the recording folder and use <code>meeting_saved_chat.txt</code>. Each line looks like <code>00:12:40 From Rahima Akter to Everyone : Good evening</code>. YouTube live chat lines like <code>12:40 Rahima Akter: Good evening</code> also work.</p>
                <div class="mb-3"><label class="form-label">Upload .txt file</label><input type="file" name="file" accept=".txt,text/plain" class="form-control"></div>
                <div class="mb-3"><label class="form-label">Or paste the chat</label><textarea name="transcript" rows="10" class="form-control" placeholder="00:00:15 From Nasrin Sultana : Assalamu alaikum sir">{{ old('transcript') }}</textarea></div>
                <label class="form-check"><input type="checkbox" class="form-check-input" name="replace" value="1" checked><span class="form-check-label">Replace the chat imported earlier for this lesson</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100 justify-content-center">{!! icon('upload') !!} Import chat</button></div>
        </form>
        <div class="card">
            <div class="card-body">
                <div class="form-section-title">Clear</div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('admin.community.chat.clear', $lesson->id) }}" data-confirm="Delete all imported messages for this lesson?">@csrf<input type="hidden" name="source" value="import"><button class="btn btn-outline-danger btn-sm">Delete imported messages</button></form>
                    <form method="POST" action="{{ route('admin.community.chat.clear', $lesson->id) }}" data-confirm="Delete every message students sent in this class?">@csrf<input type="hidden" name="source" value="live"><button class="btn btn-outline-danger btn-sm">Delete messages sent in class</button></form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
