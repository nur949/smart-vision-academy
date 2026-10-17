@extends('layouts.admin')
@section('title', 'Attempt '.$attempt->attempt_code)
@section('pretitle', $attempt->exam->title)
@section('actions')
    <a href="{{ route('admin.exams.results', $attempt->exam) }}" class="btn btn-outline-secondary">{!! icon('trophy') !!} Merit list</a>
    <a href="{{ route('admin.attempts.index', ['status' => 'submitted']) }}" class="btn btn-outline-secondary">{!! icon('pen') !!} Next to mark</a>
@endsection

@php $L = \App\Models\Question::LETTERS; @endphp

@section('content')
<div class="row row-cards mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Candidate</div><div class="fw-semibold">{{ $attempt->candidateName() }}</div><div class="small">{{ $attempt->candidatePhone() }}</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Marks</div><div class="kpi-value">{{ (float) $attempt->final_marks }} <span class="fs-4 text-secondary">/ {{ (float) $attempt->total_marks }}</span></div><div class="small">MCQ {{ (float) $attempt->gross_marks }}, negative -{{ (float) $attempt->negative_marks }}, written {{ (float) $attempt->written_marks }}</div></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><div class="small text-secondary">Status</div><span class="badge {{ status_badge($attempt->status) }}">{{ \App\Models\ExamAttempt::STATUSES[$attempt->status] }}</span><div class="small mt-1">Merit {{ $attempt->merit_position ?? '-' }}, time {{ $attempt->durationLabel() }}, submitted {{ dhaka_time($attempt->submitted_at) }}</div></div></div></div>
</div>

<form method="POST" action="{{ route('admin.attempts.mark', $attempt) }}">
    @csrf
    @foreach ($attempt->exam->questions as $i => $q)
        @php $a = $answers->get($q->id); $max = (float) ($q->pivot->marks ?? $q->marks); @endphp
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex justify-content-between gap-3">
                    <div class="fw-medium">{{ $i + 1 }}. {{ $q->question }}</div>
                    <span class="badge bg-secondary-lt text-nowrap">{{ $max }} marks</span>
                </div>
                @if ($q->image)<img src="{{ media($q->image) }}" alt="" class="mt-2 rounded" style="max-height:200px">@endif
                @if ($q->isMcq())
                    <div class="mt-2">
                        @foreach ($q->options ?? [] as $oi => $opt)
                            @php $chosen = $a && (int) $a->selected_option === $oi && $a->selected_option !== null; $right = (int) $q->correct_option === $oi; @endphp
                            <div class="small py-1 px-2 rounded mb-1 {{ $right ? 'bg-green-lt' : ($chosen ? 'bg-red-lt' : '') }}">{{ $L[$oi] }}. {{ $opt }} @if ($chosen)<strong>(chosen)</strong>@endif</div>
                        @endforeach
                        <div class="small text-secondary mt-1">
                            @if (! $a || $a->selected_option === null) Not answered @elseif ($a->is_correct) Correct, +{{ $max }} @else Wrong, -{{ (float) $attempt->exam->negative_mark }} @endif
                        </div>
                    </div>
                @else
                    <div class="answer-box mt-2">{{ $a?->answer_text ?: 'No written answer.' }}</div>
                    @if ($a?->answer_file)
                        <a href="{{ route('admin.file', ['path' => $a->answer_file]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary mt-2">{!! icon('file-text') !!} Open uploaded answer</a>
                    @endif
                    <div class="row mt-3">
                        <div class="col-md-3"><label class="form-label">Marks (max {{ $max }})</label><input type="number" step="0.25" min="0" max="{{ $max }}" class="form-control" name="marks[{{ $q->id }}]" value="{{ $a?->marks_awarded !== null ? (float) $a->marks_awarded : '' }}"></div>
                        <div class="col-md-9"><label class="form-label">Feedback</label><input class="form-control" name="feedback[{{ $q->id }}]" value="{{ $a?->feedback }}"></div>
                    </div>
                @endif
            </div>
        </div>
    @endforeach
    <div class="card mb-3"><div class="card-body"><label class="form-label">Overall feedback to the candidate</label><textarea class="form-control" name="overall_feedback" rows="3">{{ $attempt->feedback }}</textarea></div></div>
    @if ($attempt->exam->hasWritten())
        <div class="sticky-actions"><button class="btn btn-primary">{!! icon('check') !!} Save marks</button></div>
    @endif
</form>
@endsection
