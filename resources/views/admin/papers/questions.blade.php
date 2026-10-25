@extends('layouts.admin')
@section('title', 'Paper questions')
@section('pretitle', $paper->title)
@section('actions')
    <a href="{{ route('admin.resource.edit', ['papers', $paper->id]) }}" class="btn btn-outline-secondary">{!! icon('settings') !!} Paper details</a>
    <a href="{{ route('admin.questions.import', ['paper' => $paper->id]) }}" class="btn btn-outline-secondary">{!! icon('upload') !!} Import into this paper</a>
    <a href="{{ route('admin.resource.create', 'questions') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{!! icon('plus') !!} New question</a>
    @if ($paper->slug)
        <a href="{{ route('qb.paper', $paper->slug) }}" target="_blank" rel="noopener" class="btn btn-primary">{!! icon('eye') !!} View paper</a>
    @endif
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-xl-7">
        <form method="POST" action="{{ route('admin.papers.questions.update', $paper) }}" class="card">
            @csrf
            <div class="card-header">
                <h3 class="card-title">On this paper: {{ $paper->questions->count() }} questions</h3>
            </div>
            <div class="table-responsive">
                <table class="table card-table table-vcenter">
                    <thead><tr><th class="w-1">No.</th><th class="w-1">Section</th><th>Question</th><th class="w-1"></th></tr></thead>
                    <tbody>
                    @forelse ($paper->questions as $q)
                        <tr>
                            <td><input type="number" min="0" class="form-control form-control-sm" style="width:72px" name="rows[{{ $q->id }}][number]" value="{{ $q->pivot->number }}" aria-label="Number of question {{ $q->id }}"></td>
                            <td><input type="text" maxlength="80" class="form-control form-control-sm" style="width:120px" name="rows[{{ $q->id }}][section]" value="{{ $q->pivot->section }}" list="paper-sections" aria-label="Section of question {{ $q->id }}"></td>
                            <td>
                                <div class="small">{{ \Illuminate\Support\Str::limit($q->question, 140) }}</div>
                                <div class="small text-secondary">
                                    <span class="badge bg-secondary-lt">{{ strtoupper($q->type) }}</span> #{{ $q->id }} {{ $q->subject?->name }}
                                    @if ($q->isMcq()) Answer: <strong>{{ $q->correctLetter() }}</strong>@endif
                                    @unless ($q->explanation_reviewed)<span class="badge bg-yellow-lt">Needs review</span>@endunless
                                </div>
                            </td>
                            <td class="text-nowrap">
                                <a href="{{ route('admin.resource.edit', ['questions', $q->id]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary btn-icon" title="Edit question">{!! icon('edit') !!}</a>
                                <button name="remove" value="{{ $q->id }}" class="btn btn-sm btn-outline-danger btn-icon" title="Remove from paper">{!! icon('x') !!}</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-5">No questions on this paper yet. Pick from the bank on the right or import a spreadsheet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <datalist id="paper-sections">@foreach ($sections as $s)<option value="{{ $s }}">@endforeach</datalist>
            </div>
            @if ($paper->questions->isNotEmpty())
                <div class="card-footer d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-primary">{!! icon('check') !!} Save numbers and sections</button>
                    <button name="renumber" value="1" class="btn btn-outline-secondary">Save and renumber 1 to {{ $paper->questions->count() }}</button>
                    <span class="small text-secondary">Questions are listed by number. Removing a question keeps it in the bank.</span>
                </div>
            @endif
        </form>
    </div>

    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Question bank</h3></div>
            <div class="card-body border-bottom">
                <form method="GET" class="d-flex flex-wrap gap-2">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search text or ID" style="max-width:180px" aria-label="Search text or ID">
                    <input type="text" name="topic" value="{{ request('topic') }}" class="form-control" placeholder="Topic" style="max-width:130px" aria-label="Topic">
                    <select name="subject" class="form-select w-auto" data-autosubmit aria-label="Subject"><option value="">All subjects</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject') == $id)>{{ $n }}</option>@endforeach</select>
                    <select name="type" class="form-select w-auto" data-autosubmit aria-label="Type"><option value="">All types</option>@foreach (\App\Models\Question::TYPES as $k => $n)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $n }}</option>@endforeach</select>
                    @if ($tags->isNotEmpty())
                        <select name="tag" class="form-select w-auto" data-autosubmit aria-label="Tag"><option value="">All tags</option>@foreach ($tags as $id => $n)<option value="{{ $id }}" @selected(request('tag') == $id)>{{ $n }}</option>@endforeach</select>
                    @endif
                    <button class="btn btn-outline-secondary">Filter</button>
                </form>
            </div>
            <form method="POST" action="{{ route('admin.papers.questions.attach', $paper) }}">
                @csrf
                <div class="list-group list-group-flush" style="max-height:620px;overflow:auto">
                    @forelse ($bank as $q)
                        <label class="list-group-item d-flex gap-2">
                            <input type="checkbox" class="form-check-input mt-1" name="question_ids[]" value="{{ $q->id }}">
                            <span>
                                <span class="small d-block">{{ \Illuminate\Support\Str::limit($q->question, 120) }}</span>
                                <span class="small text-secondary">#{{ $q->id }} · {{ strtoupper($q->type) }} · {{ $q->subject?->name ?? 'No subject' }} {{ $q->topic ? '· '.$q->topic : '' }} {{ $q->year ? '· '.$q->year : '' }}</span>
                            </span>
                        </label>
                    @empty
                        <div class="list-group-item text-secondary small">No more matching questions in the bank.</div>
                    @endforelse
                </div>
                <div class="card-footer">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label class="form-check m-0"><input type="checkbox" class="form-check-input" data-check-all="question_ids[]"><span class="form-check-label small">Select all on page</span></label>
                        <input type="text" name="section" maxlength="80" class="form-control form-control-sm ms-auto" style="max-width:150px" placeholder="Section (optional)" list="paper-sections" aria-label="Section for attached questions">
                        <button class="btn btn-primary">{!! icon('plus') !!} Attach selected</button>
                    </div>
                    <div class="small text-secondary mt-2">New questions are numbered after the last one. Adjust numbers on the left.</div>
                </div>
            </form>
            @if ($bank->hasPages())<div class="card-footer">{{ $bank->links() }}</div>@endif
        </div>
    </div>
</div>
@endsection
