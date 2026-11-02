@extends('teach.layout')
@section('title', $exam->exists ? __('Exam settings') : __('New exam'))
@section('pretitle', __('Exams'))
@section('actions')
    @if ($exam->exists)<a href="{{ route('teach.exams.questions', $exam) }}" class="btn btn-outline-secondary">{!! icon('clipboard-check') !!} {{ __('Questions') }}</a>@endif
@endsection

@section('content')
<form method="POST" action="{{ $exam->exists ? route('teach.exams.update', $exam) : route('teach.exams.store') }}" class="row row-cards">
    @csrf
    @if ($exam->exists) @method('PUT') @endif
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label required" for="e-title">{{ __('Exam title') }}</label>
                        <input id="e-title" name="title" class="form-control" maxlength="200" required value="{{ old('title', $exam->title) }}" placeholder="{{ __('For example: Lecture 5 quiz, Medical surgical nursing') }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="e-course">{{ __('Course') }}</label>
                        <select id="e-course" name="course_id" class="form-select" required>
                            <option value="">{{ __('Choose') }}</option>
                            @foreach ($courses as $id => $t)<option value="{{ $id }}" @selected(old('course_id', $exam->course_id) == $id)>{{ $t }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="e-batch">{{ __('Batch') }}</label>
                        <select id="e-batch" name="batch_id" class="form-select">
                            <option value="">{{ __('Every batch') }}</option>
                            @foreach ($batches as $id => $label)<option value="{{ $id }}" @selected(old('batch_id', $exam->batch_id) == $id)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="e-cat">{{ __('Kind of test') }}</label>
                        <select id="e-cat" name="category" class="form-select">
                            @foreach (\App\Models\Exam::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $exam->category) === $k)>{{ __($l) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label required" for="e-min">{{ __('Minutes') }}</label>
                        <input id="e-min" type="number" name="duration_minutes" min="1" max="600" class="form-control" required value="{{ old('duration_minutes', $exam->duration_minutes) }}">
                    </div>
                    <div class="col-md-3 col-6">
                        <label class="form-label required" for="e-att">{{ __('Attempts allowed') }}</label>
                        <input id="e-att" type="number" name="max_attempts" min="1" max="100" class="form-control" required value="{{ old('max_attempts', $exam->max_attempts) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="e-start">{{ __('Opens') }}</label>
                        <input id="e-start" type="datetime-local" name="starts_at" class="form-control" value="{{ old('starts_at', $exam->starts_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="e-end">{{ __('Closes') }}</label>
                        <input id="e-end" type="datetime-local" name="ends_at" class="form-control" value="{{ old('ends_at', $exam->ends_at?->format('Y-m-d\TH:i')) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="e-ins">{{ __('Instructions for students') }}</label>
                        <textarea id="e-ins" name="instructions" rows="3" class="form-control" maxlength="5000">{{ old('instructions', $exam->instructions) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="e-neg">{{ __('Negative mark') }}</label>
                        <input id="e-neg" type="number" step="0.01" min="0" max="10" name="negative_mark" class="form-control" value="{{ old('negative_mark', (float) $exam->negative_mark) }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="e-pass">{{ __('Pass mark') }}</label>
                        <input id="e-pass" type="number" step="0.5" min="0" name="pass_mark" class="form-control" value="{{ old('pass_mark', $exam->pass_mark !== null ? (float) $exam->pass_mark : '') }}">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="e-exp">{{ __('Show explanations') }}</label>
                    <select id="e-exp" name="show_explanation" class="form-select">
                        @foreach (\App\Models\Exam::EXPLANATION as $k => $l)<option value="{{ $k }}" @selected(old('show_explanation', $exam->show_explanation) === $k)>{{ __($l) }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="e-res">{{ __('Result') }}</label>
                    <select id="e-res" name="result_mode" class="form-select">
                        @foreach (\App\Models\Exam::RESULT_MODES as $k => $l)<option value="{{ $k }}" @selected(old('result_mode', $exam->result_mode) === $k)>{{ __($l) }}</option>@endforeach
                    </select>
                </div>
                <label class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="shuffle_questions" value="1" @checked(old('shuffle_questions', $exam->shuffle_questions))><span class="form-check-label">{{ __('Shuffle questions') }}</span></label>
                <label class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="shuffle_options" value="1" @checked(old('shuffle_options', $exam->shuffle_options))><span class="form-check-label">{{ __('Shuffle options') }}</span></label>
                <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $exam->is_active))><span class="form-check-label">{{ __('Open to students') }}</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100">{{ $exam->exists ? __('Save exam') : __('Create and add questions') }}</button></div>
        </div>
    </div>
</form>
@endsection
