@extends('layouts.admin')
@section('title', 'Content approvals')
@section('pretitle', 'LMS')

@section('content')
@php $tabs = ['lesson' => 'Lessons', 'material' => 'Files', 'question' => 'Questions']; @endphp
<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs">
            @foreach ($tabs as $k => $label)
                <li class="nav-item"><a href="{{ route('admin.approvals.index', ['tab' => $k, 'status' => $status]) }}" class="nav-link {{ $tab === $k ? 'active' : '' }}">{{ $label }}@if ($counts[$k])<span class="badge bg-orange-lt ms-2">{{ $counts[$k] }}</span>@endif</a></li>
            @endforeach
        </ul>
    </div>
    <div class="card-body border-bottom py-3">
        <div class="filter-chips">
            @foreach (['pending' => 'Waiting', 'rejected' => 'Sent back', 'approved' => 'Approved'] as $k => $label)
                <a href="{{ route('admin.approvals.index', ['tab' => $tab, 'status' => $k]) }}" class="btn {{ $status === $k ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>
    <table class="table card-table table-vcenter">
        <thead><tr><th>Content</th><th>By</th><th>Updated</th><th style="min-width:280px">Decision</th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                <td class="text-break">
                    @if ($tab === 'lesson')
                        <div class="fw-medium">{{ $item->title }}</div>
                        <div class="small text-secondary">{{ $item->typeLabel() }} · {{ $item->module?->course?->title }} / {{ $item->module?->title }}@if ($item->live_at) · {{ dhaka_time($item->live_at) }}@endif</div>
                        <div class="small d-flex flex-wrap gap-2 mt-1">
                            @if ($item->video_url)<a href="{{ $item->video_url }}" target="_blank" rel="noopener">Video link</a>@endif
                            @if ($item->live_url)<a href="{{ $item->live_url }}" target="_blank" rel="noopener">Class link</a>@endif
                            @if ($item->file)<a href="{{ route('admin.approvals.file', ['lesson', $item->id]) }}" target="_blank" rel="noopener">File</a>@endif
                            <a href="{{ route('admin.resource.edit', ['lessons', $item->id]) }}">Open in editor</a>
                        </div>
                        @if ($item->body)<div class="small text-secondary mt-1">{{ \Illuminate\Support\Str::limit(strip_tags($item->body), 200) }}</div>@endif
                    @elseif ($tab === 'material')
                        <div class="fw-medium">{{ $item->title }}</div>
                        <div class="small text-secondary">{{ $item->lesson?->module?->course?->title }} / {{ $item->lesson?->title }}</div>
                        <a class="small" href="{{ route('admin.approvals.file', ['material', $item->id]) }}" target="_blank" rel="noopener">{{ $item->file ? 'Open file' : 'Open link' }}</a>
                    @else
                        <div>{{ $item->question }}</div>
                        <ol type="A" class="small mb-1 mt-1 ps-3">
                            @foreach ((array) $item->options as $i => $opt)<li @class(['fw-bold text-success' => $i === $item->correct_option])>{{ $opt }}</li>@endforeach
                        </ol>
                        <div class="small text-secondary">{{ $item->subject?->name }}@if ($item->topic) · {{ $item->topic }}@endif</div>
                        @if ($item->explanation)<div class="small text-secondary mt-1">Explanation: {{ $item->explanation }}</div>@endif
                    @endif
                </td>
                <td class="small">{{ $item->author?->name ?? 'Unknown' }}</td>
                <td class="small text-secondary text-nowrap">{{ dhaka_time($item->updated_at) }}</td>
                <td>
                    @if ($status === 'pending')
                        <form method="POST" action="{{ route('admin.approvals.review', [$tab, $item->id]) }}" class="d-flex flex-column gap-2">
                            @csrf
                            <input name="review_note" class="form-control form-control-sm" maxlength="500" placeholder="Note for the teacher (needed to send back)" aria-label="Review note">
                            <div class="btn-list">
                                <button name="decision" value="approved" class="btn btn-sm btn-success">{!! icon('check') !!} Approve</button>
                                <button name="decision" value="rejected" class="btn btn-sm btn-outline-danger">Send back</button>
                            </div>
                        </form>
                    @else
                        <div class="small">{{ $item->reviewer?->name }} · {{ dhaka_time($item->reviewed_at) }}</div>
                        @if ($item->review_note)<div class="small text-secondary">{{ $item->review_note }}</div>@endif
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-secondary py-5">Nothing here.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if ($items->hasPages())<div class="card-footer">{{ $items->links() }}</div>@endif
</div>
<p class="small text-secondary mt-2">Turn the review step on or off under Site settings, LMS: "Require approval for teacher uploads".</p>
@endsection
