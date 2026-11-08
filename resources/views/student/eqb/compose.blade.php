@extends('layouts.student')
@php $editing = $paper->exists; @endphp
@section('title', $editing ? __('Edit paper') : __('Build your paper'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-eqb.css') }}?v={{ filemtime(public_path('assets/site/mod-eqb.css')) }}">@endpush
@push('scripts')<script src="{{ asset('assets/site/mod-eqb.js') }}?v={{ filemtime(public_path('assets/site/mod-eqb.js')) }}" defer></script>@endpush

@php
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $per = (float) old('marks_per_question', $paper->marks_per_question ?? 1);
    $total = \App\Services\Eqb::totalMarks($questions, $per);
    $over = $questions->count() > $limit;
@endphp

@section('dash')
<div class="ld-head">
    <div><small>{{ __('Question paper builder') }}</small><h1>{{ $editing ? __('Edit paper') : __('Build your paper') }}</h1></div>
    <div class="ld-head-actions">
        <a href="{{ route('student.eqb.index') }}" class="tbtn tbtn-ghostdark">{!! icon('plus') !!} {{ __('Add questions') }}</a>
        <a href="{{ route('student.eqb.papers') }}" class="tbtn tbtn-ghostdark">{!! icon('list') !!} {{ __('My papers') }}</a>
    </div>
</div>

@if ($questions->isEmpty())
    <div class="eq-empty">
        {!! icon('clipboard') !!}
        <h3>{{ __('Your question basket is empty') }}</h3>
        <p>{{ __('Add questions from the builder or from any Question Bank page with the Add to paper button.') }}</p>
        <a href="{{ route('student.eqb.index') }}" class="tbtn tbtn-red">{!! icon('plus') !!} {{ __('Find questions') }}</a>
    </div>
@else
<div class="eq-compose" data-eqb-compose>
    <form method="POST" action="{{ $editing ? route('student.eqb.update', $paper) : route('student.eqb.store') }}" class="eq-form" id="eq-form">
        @csrf
        @if ($editing) @method('PUT') @endif
        <h2>{{ __('Paper details') }}</h2>

        <div class="field">
            <label for="eq-title">{{ __('Paper title') }}</label>
            <input id="eq-title" name="title" class="input @error('title') is-invalid @enderror" maxlength="200" required value="{{ old('title', $paper->title) }}" placeholder="{{ __('For example: Weekly test, Anatomy') }}">
            @error('title')<small class="eq-err">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="eq-exam">{{ __('Institution or exam name') }}</label>
            <input id="eq-exam" name="exam_line" class="input @error('exam_line') is-invalid @enderror" maxlength="200" value="{{ old('exam_line', $paper->exam_line) }}" placeholder="{{ __('Printed above the title') }}">
            @error('exam_line')<small class="eq-err">{{ $message }}</small>@enderror
        </div>
        <div class="eq-form-row">
            <div class="field">
                <label for="eq-dur">{{ __('Time (minutes)') }}</label>
                <input id="eq-dur" name="duration_minutes" type="number" inputmode="numeric" min="1" max="600" class="input @error('duration_minutes') is-invalid @enderror" value="{{ old('duration_minutes', $paper->duration_minutes) }}">
                @error('duration_minutes')<small class="eq-err">{{ $message }}</small>@enderror
            </div>
            <div class="field">
                <label for="eq-per">{{ __('Marks per question') }}</label>
                <input id="eq-per" name="marks_per_question" type="number" inputmode="decimal" min="0.25" max="100" step="0.25" required class="input @error('marks_per_question') is-invalid @enderror" value="{{ rtrim(rtrim(number_format($per, 2, '.', ''), '0'), '.') }}" data-eqb-per>
                @error('marks_per_question')<small class="eq-err">{{ $message }}</small>@enderror
            </div>
        </div>
        <p class="eq-total">
            <span>{{ __('Total marks') }}</span>
            <b data-eqb-total data-bn="{{ is_bn() ? '1' : '' }}">{{ num($total) }}</b>
            <small><span data-eqb-qcount>{{ num($questions->count()) }}</span> {{ __('questions') }}</small>
        </p>
        <div class="field">
            <label for="eq-ins">{{ __('Instructions') }}</label>
            <textarea id="eq-ins" name="instructions" rows="3" maxlength="2000" class="input @error('instructions') is-invalid @enderror" placeholder="{{ __('For example: Answer all questions. Each wrong answer deducts 0.25 marks.') }}">{{ old('instructions', $paper->instructions) }}</textarea>
            @error('instructions')<small class="eq-err">{{ $message }}</small>@enderror
        </div>

        <fieldset class="eq-choice">
            <legend>{{ __('Question order') }}</legend>
            @foreach (\App\Models\EqbPaper::ORDERS as $value => $label)
                <label class="eq-radio"><input type="radio" name="question_order" value="{{ $value }}" @checked(old('question_order', $paper->question_order ?: 'added') === $value)> <span>{{ __($label) }}</span></label>
            @endforeach
            @if ($editing && $paper->question_order === 'shuffle')
                <label class="eq-check"><input type="checkbox" name="reshuffle" value="1"> <span>{{ __('Shuffle again when saving') }}</span></label>
            @endif
        </fieldset>

        <fieldset class="eq-choice">
            <legend>{{ __('Print layout') }}</legend>
            <label class="eq-check"><input type="hidden" name="two_columns" value="0"><input type="checkbox" name="two_columns" value="1" @checked(old('two_columns', $paper->two_columns))> <span>{{ __('Two columns on the page') }}</span></label>
        </fieldset>

        <fieldset class="eq-choice">
            <legend>{{ __('Answers') }}</legend>
            @if ($answersAllowed)
                <label class="eq-check"><input type="hidden" name="include_answers" value="0"><input type="checkbox" name="include_answers" value="1" @checked(old('include_answers', $paper->include_answers))> <span>{{ __('Add an answer key on a separate page') }}</span></label>
                <label class="eq-check"><input type="hidden" name="include_explanations" value="0"><input type="checkbox" name="include_explanations" value="1" @checked(old('include_explanations', $paper->include_explanations))> <span>{{ __('Add explanations') }}</span></label>
                <small class="eq-hint">{{ __('Only answers already released in the Question Bank are printed.') }}</small>
            @else
                <label class="eq-check is-off"><input type="checkbox" disabled> <span>{{ __('Add an answer key on a separate page') }}</span></label>
                <label class="eq-check is-off"><input type="checkbox" disabled> <span>{{ __('Add explanations') }}</span></label>
                <small class="eq-hint">{{ __('The answer key and explanations come with Smart Vision Pro.') }} <a href="{{ route('exampro.subscribe') }}">{{ __('Get Pro') }}</a></small>
            @endif
        </fieldset>

        @unless ($editing)
            <label class="eq-check"><input type="checkbox" name="clear_basket" value="1" @checked(old('clear_basket'))> <span>{{ __('Empty the basket after saving') }}</span></label>
        @endunless

        @if ($over)<p class="eq-warn">{!! icon('alert') !!} {{ __('Free papers can have up to :n questions. Smart Vision Pro removes the limit.', ['n' => num($limit)]) }}</p>@endif
        <button class="tbtn tbtn-red eq-save" @disabled($over)>{!! icon('printer') !!} {{ $editing ? __('Save and open the paper') : __('Save and open the paper') }}</button>
    </form>

    <section class="eq-picked" aria-labelledby="eq-picked-h">
        <div class="eq-picked-head">
            <h2 id="eq-picked-h">{{ $editing ? __('Questions in this paper') : __('Questions in your basket') }}</h2>
            @unless ($editing)
                <form method="POST" action="{{ route('student.eqb.basket.clear') }}" data-confirm="{{ __('Remove every question from your basket?') }}">
                    @csrf @method('DELETE')
                    <button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('trash') !!} {{ __('Empty basket') }}</button>
                </form>
            @endunless
        </div>
        @if ($editing)<p class="eq-hint">{{ __('Tick questions to take them out of this paper when you save.') }}</p>@endif
        <ol class="eq-list eq-list-compact">
            @foreach ($questions as $q)
                <li class="eq-item is-in" data-eqb-item data-eqb-q data-marks="{{ ! $q->isMcq() && (float) $q->marks > 0 ? (float) $q->marks : '' }}">
                    <div class="eq-item-meta">
                        <span class="eq-no">{{ num($loop->iteration) }}</span>
                        <span class="eq-type">{{ $q->isMcq() ? __('MCQ') : __('Written') }}</span>
                        @if ($q->subject)<span>{{ $q->subject->label() }}</span>@endif
                        @if (! $q->isMcq() && (float) $q->marks > 0)<span>{{ __(':n marks', ['n' => num((float) $q->marks)]) }}</span>@endif
                    </div>
                    <p class="eq-item-text">{{ $q->question }}</p>
                    @if ($q->isMcq() && $q->options)
                        <ol class="eq-opts">@foreach ($q->options as $i => $opt)<li><b>{{ $letters[$i] ?? ($i + 1) }}.</b> {{ $opt }}</li>@endforeach</ol>
                    @endif
                    @if ($editing)
                        <label class="eq-check eq-remove"><input type="checkbox" name="remove[]" value="{{ $q->id }}" form="eq-form" data-eqb-remove> <span>{{ __('Remove from paper') }}</span></label>
                    @else
                        <button type="button" class="eq-toggle" data-eqb-toggle="{{ route('student.eqb.basket.toggle', $q) }}" data-eqb-drop aria-pressed="true" data-label-add="{{ __('Add to paper') }}" data-label-added="{{ __('In paper') }}">
                            <span class="eq-toggle-ic" aria-hidden="true">{!! icon('trash') !!}</span>
                            <span>{{ __('Remove') }}</span>
                        </button>
                    @endif
                </li>
            @endforeach
        </ol>
    </section>
</div>
@endif
@endsection
