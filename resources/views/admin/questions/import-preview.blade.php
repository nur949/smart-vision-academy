@extends('layouts.admin')
@section('title', 'Check the import')
@section('pretitle', 'Import questions')
@section('actions')
    <form method="POST" action="{{ route('admin.questions.import.discard', $token) }}">
        @csrf
        <button class="btn btn-outline-secondary">{!! icon('x') !!} Cancel import</button>
    </form>
@endsection

@php
    $valid = $counts['valid'] ?? 0;
    $dupes = $counts['duplicate'] ?? 0;
    $links = $counts['link'] ?? 0;
    $errorRows = $counts['error'] ?? 0;
    $statusBadge = ['valid' => ['bg-green-lt', 'New'], 'duplicate' => ['bg-yellow-lt', 'Possible duplicate'], 'link' => ['bg-blue-lt', 'Link existing'], 'error' => ['bg-red-lt', 'Error']];
@endphp

@section('content')
<form method="POST" action="{{ route('admin.questions.import.confirm', $token) }}">
    @csrf
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap gap-4 align-items-baseline">
                <div><div class="text-secondary small">File</div><div class="fw-medium text-break">{{ $batch['file'] }}</div></div>
                <div><div class="text-secondary small">New questions</div><div class="h3 m-0">{{ $valid }}</div></div>
                <div><div class="text-secondary small">Possible duplicates</div><div class="h3 m-0">{{ $dupes }}</div></div>
                <div><div class="text-secondary small">Links to existing</div><div class="h3 m-0">{{ $links }}</div></div>
                <div><div class="text-secondary small">Rows with errors</div><div class="h3 m-0 {{ $errorRows ? 'text-danger' : '' }}">{{ $errorRows }}</div></div>
                @if ($paper)<div><div class="text-secondary small">Adds to paper</div><div class="fw-medium">{{ $paper->title }}</div></div>@endif
                @if ($exam)<div><div class="text-secondary small">Adds to exam</div><div class="fw-medium">{{ $exam->title }}</div></div>@endif
            </div>
            <p class="text-secondary small mt-3 mb-0">Nothing is saved yet. Rows with errors are skipped. For a possible duplicate, linking reuses the existing question so a repeated question is stored once and shows every paper it came from.</p>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead>
                <tr><th class="w-1">Row</th><th class="w-1">Status</th><th>Question</th><th>Subject</th><th class="w-1">Answer</th><th class="w-1">No.</th><th>Check</th></tr>
                </thead>
                <tbody>
                @foreach ($rows as $i => $row)
                    <tr class="{{ $row['status'] === 'error' ? 'bg-red-lt' : '' }}">
                        <td class="text-secondary">{{ $row['line'] }}</td>
                        <td><span class="badge {{ $statusBadge[$row['status']][0] }}">{{ $statusBadge[$row['status']][1] }}</span></td>
                        <td style="min-width:240px">
                            <div class="small text-break">{{ $row['excerpt'] ?: '-' }}</div>
                            @if ($row['tags'] !== '')<div class="small text-secondary">Tags: {{ $row['tags'] }}</div>@endif
                        </td>
                        <td class="small text-secondary">
                            {{ $row['subject_name'] ?? '-' }}
                            @if ($row['new_subject'])<span class="badge bg-secondary-lt">New subject</span>@endif
                        </td>
                        <td class="small">
                            @if (($row['data']['type'] ?? null) === 'mcq')
                                {{ \App\Models\Question::LETTERS[$row['data']['correct_option']] ?? '-' }}
                            @elseif (($row['data']['type'] ?? null) === 'written')
                                Written
                            @endif
                        </td>
                        <td class="small">{{ $row['number'] ?? '' }}{{ $row['section'] ? ' ('.$row['section'].')' : '' }}</td>
                        <td class="small" style="min-width:220px">
                            @if ($row['message'])<div class="{{ $row['status'] === 'error' ? 'text-danger' : '' }}">{{ $row['message'] }}</div>@endif
                            @if ($row['status'] === 'duplicate')
                                @if ($row['match_id'])
                                    <div class="text-secondary text-break mb-1">
                                        <a href="{{ route('admin.resource.edit', ['questions', $row['match_id']]) }}" target="_blank" rel="noopener">#{{ $row['match_id'] }}</a>
                                        {{ $row['match_text'] }}
                                    </div>
                                @endif
                                <div class="d-flex flex-wrap gap-3">
                                    <label class="form-check m-0"><input type="radio" class="form-check-input" name="choice[{{ $i }}]" value="link" checked><span class="form-check-label">Link existing</span></label>
                                    <label class="form-check m-0"><input type="radio" class="form-check-input" name="choice[{{ $i }}]" value="new"><span class="form-check-label">Create new</span></label>
                                </div>
                            @elseif ($row['status'] === 'link' && $row['match_id'])
                                <a href="{{ route('admin.resource.edit', ['questions', $row['match_id']]) }}" target="_blank" rel="noopener">Open #{{ $row['match_id'] }}</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex flex-wrap align-items-center gap-2">
            <button class="btn btn-primary" @disabled($valid + $dupes + $links === 0)>{!! icon('check') !!} Import {{ $valid + $dupes + $links }} rows</button>
            <span class="small text-secondary">Saved in one step. If anything fails, nothing is saved.</span>
        </div>
    </div>
</form>
@endsection
