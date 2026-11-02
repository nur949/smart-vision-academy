@extends('layouts.admin')
@section('title', $exam->exists ? 'Exam settings' : 'New exam')
@section('pretitle', $exam->exists ? $exam->title : 'Examination')
@section('actions')
    <a href="{{ route('admin.exams.index') }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} Exams</a>
    @if ($exam->exists)
        <a href="{{ route('admin.exams.questions', $exam) }}" class="btn btn-outline-secondary">{!! icon('list') !!} Questions</a>
        <a href="{{ route('admin.exams.results', $exam) }}" class="btn btn-outline-secondary">{!! icon('trophy') !!} Results</a>
    @endif
@endsection

@php $v = fn ($k, $d = null) => old($k, $exam->{$k} ?? $d); $dt = fn ($k) => old($k, $exam->{$k} ? $exam->{$k}->format('Y-m-d\TH:i') : ''); @endphp

@section('content')
<form method="POST" action="{{ $exam->exists ? route('admin.exams.update', $exam) : route('admin.exams.store') }}">
    @csrf
    @if ($exam->exists) @method('PUT') @endif
    <div class="row row-cards">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3"><label class="form-label">Exam title <span class="text-danger">*</span></label><input class="form-control" name="title" value="{{ $v('title') }}" required placeholder="For example: BNMC Licensing Model Test 05"></div>
                    <div class="mb-3"><label class="form-label">URL</label><div class="input-group"><span class="input-group-text">/tests/</span><input class="form-control" name="slug" value="{{ $v('slug') }}" data-slug-source="title" placeholder="Generated automatically"></div></div>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">Question type</label>
                            <select name="type" class="form-select">@foreach (\App\Models\Exam::TYPES as $k => $l)<option value="{{ $k }}" @selected($v('type') === $k)>{{ $l }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4 mb-3"><label class="form-label">Assessment</label>
                            <select name="category" class="form-select">@foreach (\App\Models\Exam::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($v('category') === $k)>{{ $l }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4 mb-3 col-12"><label class="form-label">Who can take it</label>
                            <select name="access" class="form-select">@foreach (\App\Models\Exam::ACCESS as $k => $l)<option value="{{ $k }}" @selected($v('access') === $k)>{{ $l }}</option>@endforeach</select>
                        </div>
                    </div>
                    <div class="row" data-show-when="access=course,login,public">
                        <div class="col-md-6 mb-3"><label class="form-label">Course</label>
                            <select name="course_id" class="form-select"><option value="">None</option>@foreach ($courses as $id => $t)<option value="{{ $id }}" @selected($v('course_id') == $id)>{{ $t }}</option>@endforeach</select>
                            <div class="form-hint">Required for course-only exams.</div>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Batch (optional)</label>
                            <select name="batch_id" class="form-select"><option value="">All batches</option>@foreach ($batches as $id => $t)<option value="{{ $id }}" @selected($v('batch_id') == $id)>{{ $t }}</option>@endforeach</select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label">Exam system</label>
                            <select name="kind" class="form-select">@foreach (\App\Models\Exam::KINDS as $k => $l)<option value="{{ $k }}" @selected(($v('kind') ?: 'standard') === $k)>{{ $l }}</option>@endforeach</select>
                            <div class="form-hint">Weekly and scholarship tests need a login and appear on their own pages.</div>
                        </div>
                        <div class="col-md-6 mb-3"><label class="form-label">Price tier</label>
                            <select name="tier" class="form-select">@foreach (\App\Models\Exam::TIERS as $k => $l)<option value="{{ $k }}" @selected(($v('tier') ?: 'free') === $k)>{{ $l }}</option>@endforeach</select>
                            <div class="form-hint">Paid tests open with a test pack, the monthly subscription or the course enrollment.</div>
                        </div>
                    </div>
                    <div class="mb-3"><label class="form-label">Subject</label>
                        <select name="subject_id" class="form-select"><option value="">Mixed / none</option>@foreach ($subjects as $id => $t)<option value="{{ $id }}" @selected($v('subject_id') == $id)>{{ $t }}</option>@endforeach</select>
                    </div>
                    <div class="mb-3"><label class="form-label">Short description</label><textarea class="form-control" name="description" rows="2">{{ $v('description') }}</textarea></div>
                    <div class="mb-3"><label class="form-label">Instructions shown before starting</label><textarea class="form-control" name="instructions" rows="4" placeholder="One rule per line">{{ $v('instructions') }}</textarea></div>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-body">
                    <div class="form-section-title">SEO</div>
                    <div class="mb-3"><label class="form-label">SEO title</label><input class="form-control" name="meta_title" value="{{ $v('meta_title') }}"></div>
                    <div class="mb-0"><label class="form-label">SEO description</label><textarea class="form-control" name="meta_description" rows="2">{{ $v('meta_description') }}</textarea></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section-title">Timing and attempts</div>
                    <div class="mb-3"><label class="form-label">Duration (minutes)</label><input type="number" min="1" class="form-control" name="duration_minutes" value="{{ $v('duration_minutes', 30) }}" required><div class="form-hint">Auto-submits when time runs out.</div></div>
                    <div class="mb-3"><label class="form-label">Opens at</label><input type="datetime-local" class="form-control" name="starts_at" value="{{ $dt('starts_at') }}"></div>
                    <div class="mb-3"><label class="form-label">Closes at</label><input type="datetime-local" class="form-control" name="ends_at" value="{{ $dt('ends_at') }}"></div>
                    <div class="mb-3"><label class="form-label">Attempts allowed</label><input type="number" min="1" class="form-control" name="max_attempts" value="{{ $v('max_attempts', 1) }}"></div>
                    <label class="form-check"><input type="hidden" name="shuffle_questions" value="0"><input type="checkbox" class="form-check-input" name="shuffle_questions" value="1" @checked($v('shuffle_questions'))><span class="form-check-label">Random question order</span></label>
                    <label class="form-check"><input type="hidden" name="shuffle_options" value="0"><input type="checkbox" class="form-check-input" name="shuffle_options" value="1" @checked($v('shuffle_options'))><span class="form-check-label">Random option order</span></label>
                    <label class="form-check"><input type="hidden" name="allow_written_upload" value="0"><input type="checkbox" class="form-check-input" name="allow_written_upload" value="1" @checked($v('allow_written_upload'))><span class="form-check-label">Allow photo or PDF upload for written answers</span></label>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-section-title">Marking</div>
                    <div class="mb-3"><label class="form-label">Negative mark per wrong MCQ</label><input type="number" step="0.01" min="0" class="form-control" name="negative_mark" value="{{ (float) $v('negative_mark', 0) }}"><div class="form-hint">For example 0.25. Use 0 for none.</div></div>
                    <div class="mb-3"><label class="form-label">Tab switch limit</label><input type="number" min="0" max="20" class="form-control" name="tab_switch_limit" value="{{ (int) $v('tab_switch_limit', 3) }}"><div class="form-hint">Answers are submitted automatically after the student leaves the exam screen this many times. 0 turns it off.</div></div>
                    <div class="mb-3"><label class="form-label">Pass mark</label><input type="number" step="0.01" min="0" class="form-control" name="pass_mark" value="{{ $v('pass_mark') }}"></div>
                    <div class="mb-3"><label class="form-label">Show result</label>
                        <select name="result_mode" class="form-select">@foreach (\App\Models\Exam::RESULT_MODES as $k => $l)<option value="{{ $k }}" @selected($v('result_mode') === $k)>{{ $l }}</option>@endforeach</select>
                    </div>
                    <div class="mb-0"><label class="form-label">Show explanations</label>
                        <select name="show_explanation" class="form-select">@foreach (\App\Models\Exam::EXPLANATION as $k => $l)<option value="{{ $k }}" @selected($v('show_explanation') === $k)>{{ $l }}</option>@endforeach</select>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-body">
                    <div class="form-section-title">Publishing</div>
                    <label class="form-check"><input type="hidden" name="collect_guest_info" value="0"><input type="checkbox" class="form-check-input" name="collect_guest_info" value="1" @checked($v('collect_guest_info', true))><span class="form-check-label">Ask guests for name and mobile (public tests)</span></label>
                    <label class="form-check"><input type="hidden" name="is_featured" value="0"><input type="checkbox" class="form-check-input" name="is_featured" value="1" @checked($v('is_featured'))><span class="form-check-label">Feature on home page</span></label>
                    <label class="form-check"><input type="hidden" name="is_active" value="0"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked($v('is_active', true))><span class="form-check-label">Active</span></label>
                </div>
            </div>
        </div>
    </div>
    <div class="sticky-actions mt-3 d-flex gap-2">
        <button class="btn btn-primary">{!! icon('check') !!} {{ $exam->exists ? 'Save exam' : 'Create and add questions' }}</button>
        @if ($exam->exists)
            <button form="delete-exam" class="btn btn-outline-danger ms-auto">{!! icon('trash') !!} Delete exam</button>
        @endif
    </div>
</form>
@if ($exam->exists)
    <form id="delete-exam" method="POST" action="{{ route('admin.exams.destroy', $exam) }}" data-confirm="Delete this exam and all its attempts and results?">@csrf @method('DELETE')</form>
@endif
@endsection
