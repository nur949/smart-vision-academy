@extends('layouts.admin')
@section('title', 'Questions')
@section('pretitle', $exam->title)
@section('actions')
    <a href="{{ route('admin.exams.edit', $exam) }}" class="btn btn-outline-secondary">{!! icon('settings') !!} Settings</a>
    <a href="{{ route('admin.questions.import', ['exam' => $exam->id]) }}" class="btn btn-outline-secondary">{!! icon('upload') !!} Import into this exam</a>
    <a href="{{ route('admin.resource.create', 'questions') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{!! icon('plus') !!} New question</a>
    <a href="{{ route('exams.show', $exam->slug) }}" target="_blank" rel="noopener" class="btn btn-primary">{!! icon('eye') !!} Preview</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-xl-7">
        <form method="POST" action="{{ route('admin.exams.questions.update', $exam) }}" class="card">
            @csrf
            <div class="card-header">
                <h3 class="card-title">In this exam: {{ $exam->questions->count() }} questions, {{ $exam->totalMarks() }} marks</h3>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th class="w-1">Order</th><th>Question</th><th class="w-1">Marks</th><th class="w-1"></th></tr></thead>
                    <tbody>
                    @forelse ($exam->questions as $q)
                        <tr>
                            <td><input type="number" class="form-control form-control-sm" style="width:70px" name="rows[{{ $q->id }}][sort]" value="{{ $q->pivot->sort_order }}"></td>
                            <td>
                                <div class="small">{{ \Illuminate\Support\Str::limit($q->question, 140) }}</div>
                                <div class="small text-secondary">
                                    <span class="badge bg-secondary-lt">{{ strtoupper($q->type) }}</span> {{ $q->subject?->name }}
                                    @if ($q->isMcq()) Answer: <strong>{{ $q->correctLetter() }}</strong>@endif
                                </div>
                            </td>
                            <td><input type="number" step="0.01" class="form-control form-control-sm" style="width:80px" name="rows[{{ $q->id }}][marks]" value="{{ $q->pivot->marks }}" placeholder="{{ (float) $q->marks }}"></td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.resource.edit', ['questions', $q->id]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit">{!! icon('edit') !!}</a>
                                <button name="remove" value="{{ $q->id }}" class="btn btn-sm btn-outline-danger btn-icon" title="Remove from exam">{!! icon('x') !!}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-5">No questions yet. Pick from the bank on the right, add random questions, or import a spreadsheet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($exam->questions->isNotEmpty())
                <div class="card-footer"><button class="btn btn-primary">{!! icon('check') !!} Save order and marks</button> <span class="small text-secondary ms-2">Empty marks use the question's own marks.</span></div>
            @endif
        </form>
    </div>

    <div class="col-xl-5">
        <form method="POST" action="{{ route('admin.exams.attach', $exam) }}" class="card mb-3">
            @csrf
            <div class="card-body">
                <div class="form-section-title">Add random questions</div>
                <div class="d-flex gap-2">
                    <input type="number" name="random_count" min="1" max="200" class="form-control" placeholder="How many" style="max-width:120px" required>
                    <select name="random_subject" class="form-select"><option value="">Any subject</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                    <button class="btn btn-outline-primary">Add</button>
                </div>
            </div>
        </form>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Question bank</h3></div>
            <div class="card-body border-bottom">
                <form method="GET" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search text" style="max-width:180px">
                    <input type="text" name="topic" value="{{ request('topic') }}" class="form-control" placeholder="Topic" style="max-width:130px">
                    <select name="subject" class="form-select w-auto" data-autosubmit><option value="">All subjects</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject') == $id)>{{ $n }}</option>@endforeach</select>
                    <button class="btn btn-outline-secondary">Filter</button>
                </form>
            </div>
            <form method="POST" action="{{ route('admin.exams.attach', $exam) }}">
                @csrf
                <div class="list-group list-group-flush" style="max-height:620px;overflow:auto">
                    @forelse ($bank as $q)
                        <label class="list-group-item d-flex gap-2">
                            <input type="checkbox" class="form-check-input mt-1" name="question_ids[]" value="{{ $q->id }}">
                            <span>
                                <span class="small d-block">{{ \Illuminate\Support\Str::limit($q->question, 120) }}</span>
                                <span class="small text-secondary">{{ strtoupper($q->type) }} · {{ $q->subject?->name ?? 'No subject' }} {{ $q->topic ? '· '.$q->topic : '' }} · {{ (float) $q->marks }} mark</span>
                            </span>
                        </label>
                    @empty
                        <div class="list-group-item text-secondary small">No more matching questions in the bank.</div>
                    @endforelse
                </div>
                <div class="card-footer d-flex align-items-center gap-2">
                    <label class="form-check m-0"><input type="checkbox" class="form-check-input" data-check-all="question_ids[]"><span class="form-check-label small">Select all on page</span></label>
                    <button class="btn btn-primary ms-auto">{!! icon('plus') !!} Add selected</button>
                </div>
            </form>
            @if ($bank->hasPages())<div class="card-footer">{{ $bank->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
