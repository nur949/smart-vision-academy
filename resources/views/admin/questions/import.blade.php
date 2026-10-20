@extends('layouts.admin')
@section('title', 'Import questions')
@section('pretitle', 'Question bank')
@section('actions')
    <a href="{{ route('admin.resource.index', 'questions') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Question bank</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('admin.questions.import.store') }}" enctype="multipart/form-data" class="card">
            @csrf
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Excel or CSV file <span class="text-danger">*</span></label><input type="file" name="file" class="form-control" accept=".xlsx,.csv" required></div>
                <div class="mb-3"><label class="form-label">Default subject</label>
                    <select name="subject_id" class="form-select"><option value="">Use the subject column</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                    <div class="form-hint">Used when a row has no subject. New subject names in the file are created automatically.</div>
                </div>
                <div class="mb-3"><label class="form-label">Also add to exam</label>
                    <select name="exam_id" class="form-select"><option value="">Bank only</option>@foreach ($exams as $id => $t)<option value="{{ $id }}" @selected(request('exam') == $id)>{{ $t }}</option>@endforeach</select>
                </div>
                <div class="mb-3"><label class="form-label">Also add to paper</label>
                    <select name="paper_id" class="form-select"><option value="">Not a paper</option>@foreach ($papers as $id => $t)<option value="{{ $id }}" @selected(request('paper') == $id)>{{ $t }}</option>@endforeach</select>
                    <div class="form-hint">Use the section and number columns to keep the original paper order.</div>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary">{!! icon('upload') !!} Import</button></div>
        </form>
        @if (session('import_errors'))
            <div class="card mt-3">
                <div class="card-header"><h3 class="card-title text-danger">Skipped rows</h3></div>
                <ul class="list-group list-group-flush">@foreach (session('import_errors') as $err)<li class="list-group-item small">{{ $err }}</li>@endforeach</ul>
            </div>
        @endif
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">File format</h3></div>
            <div class="card-body">
                <p>First row must be the headers below. Bangla, English and mixed text work. Save CSV files as <strong>UTF-8</strong>.</p>
                <div class="table-responsive mb-3">
                    <table class="table table-sm table-bordered small">
                        <tr><th>type</th><td><code>mcq</code> or <code>written</code></td></tr>
                        <tr><th>subject</th><td>Subject name</td></tr>
                        <tr><th>topic</th><td>Optional topic</td></tr>
                        <tr><th>question</th><td>Question text</td></tr>
                        <tr><th>option_a ... option_e</th><td>MCQ options (at least two)</td></tr>
                        <tr><th>answer</th><td><code>A</code>, <code>B</code>, <code>C</code>, <code>D</code> (or 1 to 4, or ক খ গ ঘ)</td></tr>
                        <tr><th>marks</th><td>Default 1</td></tr>
                        <tr><th>explanation</th><td>Optional</td></tr>
                        <tr><th>difficulty</th><td><code>easy</code>, <code>medium</code> or <code>hard</code></td></tr>
                    </table>
                </div>
                <div class="btn-list">
                    <a href="{{ route('admin.questions.template') }}" class="btn btn-outline-primary">{!! icon('download') !!} Excel template</a>
                    <a href="{{ route('admin.questions.template', ['format' => 'csv']) }}" class="btn btn-outline-secondary">{!! icon('download') !!} CSV template</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
