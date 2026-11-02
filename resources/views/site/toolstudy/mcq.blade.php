@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('MCQ maker: turn your notes into practice questions'))
@section('description', __('Paste nursing class notes and get fill-in-the-blank MCQs with answers in seconds. Free, works on your phone, nothing is uploaded.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'MCQ maker' => null], 'title' => '*MCQ* maker', 'text' => 'Paste your notes. The tool hides key terms, numbers and definitions and asks you to find them.'])
@php
    $strings = [
        'tooShort' => __('Paste a little more text. The tool needs at least three or four full sentences.'),
        'none' => __('Could not find enough key terms. Try notes with names, numbers with units or lines such as "Shock is ...".'),
        'question' => __('Question :n of :t'),
        'correct' => __('Correct.'),
        'wrong' => __('Not quite. The answer is :a.'),
        'next' => __('Next question'),
        'finish' => __('See score'),
        'score' => __('You scored :s out of :t.'),
        'made' => __(':n questions ready.'),
    ];
    $sample = "Shock is a life-threatening state in which tissue perfusion is not enough to meet cellular oxygen demand. Hypovolaemic shock follows loss of more than 15% of the circulating blood volume. Adrenaline is the first-line drug for anaphylactic shock and the adult intramuscular dose is 0.5 mg. Dopamine and Noradrenaline are vasopressors used when blood pressure stays low after fluids. A urine output below 0.5 ml/kg/hour suggests poor kidney perfusion. Septic shock is diagnosed when a patient with sepsis needs vasopressors to keep mean arterial pressure at or above 65 mmHg.";
@endphp
<section class="page-body"><div class="container">
    <div class="ts-mcq" data-ts-mcq data-t="{{ json_encode($strings) }}">
        <div class="ts-split">
            <form class="ts-panel" data-form>
                <div class="field">
                    <label for="ts-notes">{{ __('Your notes') }}</label>
                    <textarea id="ts-notes" class="textarea ts-notes" rows="12" maxlength="20000" data-notes placeholder="{{ __('Paste a paragraph or two from your class notes or textbook.') }}"></textarea>
                </div>
                <div class="ts-row">
                    <div class="field">
                        <label for="ts-count">{{ __('Number of questions') }}</label>
                        <select id="ts-count" class="select" data-count>
                            <option value="5">{{ num(5) }}</option>
                            <option value="10" selected>{{ num(10) }}</option>
                            <option value="15">{{ num(15) }}</option>
                            <option value="20">{{ num(20) }}</option>
                        </select>
                    </div>
                    <div class="ts-row-actions">
                        <button type="button" class="btn btn-outline" data-sample data-text="{{ $sample }}">{{ __('Try a sample') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('Make questions') }}</button>
                    </div>
                </div>
                <p class="ts-hint" data-status aria-live="polite">{{ __('Works best with English notes. Your text stays on this device.') }}</p>
            </form>

            <div class="ts-panel ts-quiz" data-quiz>
                <div class="ts-quiz-empty" data-quiz-empty>
                    {!! icon('clipboard-check') !!}
                    <p>{{ __('Your questions will appear here.') }}</p>
                </div>
                <div data-quiz-body hidden>
                    <div class="ts-bar"><span class="ts-bar-fill" data-bar></span></div>
                    <p class="ts-pos" data-pos></p>
                    <p class="ts-q" data-q></p>
                    <div class="ts-opts" data-opts role="group"></div>
                    <p class="ts-feedback" data-feedback aria-live="polite"></p>
                    <button type="button" class="btn btn-primary" data-next hidden></button>
                </div>
                <div class="ts-done" data-done hidden>
                    {!! icon('trophy') !!}
                    <h3 data-score></h3>
                    <div class="ts-done-actions">
                        <button type="button" class="btn btn-outline" data-retry>{{ __('Try again') }}</button>
                        <button type="button" class="btn btn-primary" data-remake>{{ __('New set from the same notes') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div></section>
@endsection
