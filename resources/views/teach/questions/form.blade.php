@extends('teach.layout')
@section('title', $question->exists ? __('Edit question') : __('Write a question'))
@section('pretitle', __('Question writing'))

@section('content')
@php
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $options = old('options', $question->options ?: ['', '', '', '']);
    $correct = (string) old('correct_option', $question->correct_option);
@endphp
<form method="POST" action="{{ $question->exists ? route('teach.questions.update', $question) : route('teach.questions.store') }}" class="row row-cards">
    @csrf
    @if ($question->exists) @method('PUT') @endif
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                @if ($question->exists && $question->approval_status === 'rejected' && $question->review_note)
                    <div class="alert alert-warning">{{ __('Review note: :note', ['note' => $question->review_note]) }}</div>
                @endif
                <div class="mb-3">
                    <label class="form-label required" for="q-text">{{ __('Question') }}</label>
                    <textarea id="q-text" name="question" rows="3" class="form-control" maxlength="5000" required>{{ old('question', $question->question) }}</textarea>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label required">{{ __('Options (tick the correct one)') }}</legend>
                    <div class="t-options">
                        @foreach ($options as $i => $opt)
                            <div class="t-option">
                                <input type="radio" class="form-check-input" name="correct_option" value="{{ $i }}" id="q-c{{ $i }}" @checked($correct === (string) $i) aria-label="{{ __('Option :l is correct', ['l' => $letters[$i] ?? $i + 1]) }}">
                                <label class="letter" for="q-c{{ $i }}">{{ $letters[$i] ?? $i + 1 }}</label>
                                <input type="text" name="options[{{ $i }}]" class="form-control" maxlength="1000" value="{{ $opt }}" aria-label="{{ __('Option :l', ['l' => $letters[$i] ?? $i + 1]) }}">
                            </div>
                        @endforeach
                    </div>
                </fieldset>
                <div>
                    <label class="form-label" for="q-exp">{{ __('Explanation') }}</label>
                    <textarea id="q-exp" name="explanation" rows="3" class="form-control" maxlength="5000">{{ old('explanation', $question->explanation) }}</textarea>
                    <div class="form-hint">{{ __('Why the answer is right. Students see it after the exam.') }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="q-subject">{{ __('Subject') }}</label>
                    <select id="q-subject" name="subject_id" class="form-select" required>
                        <option value="">{{ __('Choose') }}</option>
                        @foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(old('subject_id', $question->subject_id) == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="q-topic">{{ __('Topic') }}</label>
                    <input id="q-topic" name="topic" class="form-control" maxlength="200" value="{{ old('topic', $question->topic) }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="q-track">{{ __('Practice track') }}</label>
                    <select id="q-track" name="track" class="form-select">
                        @foreach (\App\Models\Question::TRACKS as $k => $l)<option value="{{ $k }}" @selected(old('track', $question->track) === $k)>{{ __($l) }}</option>@endforeach
                    </select>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="q-marks">{{ __('Marks') }}</label>
                        <input id="q-marks" type="number" step="0.25" min="0.25" max="10" name="marks" class="form-control" value="{{ old('marks', (float) $question->marks) }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="q-diff">{{ __('Difficulty') }}</label>
                        <select id="q-diff" name="difficulty" class="form-select">
                            @foreach (\App\Models\Question::DIFFICULTY as $k => $l)<option value="{{ $k }}" @selected(old('difficulty', $question->difficulty) === $k)>{{ __($l) }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                @if (\App\Models\Question::approvalRequired())<p class="small text-secondary">{{ __('The academy checks each question before it reaches the bank.') }}</p>@endif
                <button class="btn btn-primary w-100">{{ __('Save question') }}</button>
                @unless ($question->exists)<button name="another" value="1" class="btn btn-outline-secondary w-100 mt-2">{{ __('Save and write another') }}</button>@endunless
            </div>
        </div>
    </div>
</form>
@endsection
