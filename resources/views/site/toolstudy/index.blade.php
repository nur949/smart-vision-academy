@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Study tools for nursing students'))
@section('description', __('Free flashcards with spaced repetition, an MCQ maker, nursing mnemonics, drug and microbiology charts, pathophysiology flowcharts, a study planner and a Pomodoro timer.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => null], 'title' => 'Study *tools*', 'text' => 'Remember more, revise faster and keep a steady routine. Free for every nursing student.'])
@php
    $groups = [
        'Memorise' => [
            ['tools.study.flashcards', 'layers', 'Flashcards', 'Anatomy, drugs, abbreviations and microbiology. Sign in and the cards you find hard come back sooner.', $cardCount ? __(':n cards in :d decks', ['n' => num($cardCount), 'd' => num($deckCount)]) : null],
            ['tools.study.mcq', 'clipboard-check', 'MCQ maker', 'Paste your class notes and get fill-in-the-blank MCQs to practise right away.', null],
            ['tools.study.mnemonics', 'lightbulb', 'Mnemonics', 'Short memory tricks for signs, drugs, assessments and procedures.', $mnemonicCount ? __(':n mnemonics', ['n' => num($mnemonicCount)]) : null],
        ],
        'Look it up' => [
            ['tools.study.pharmacology', 'pill', 'Pharmacology chart', 'Drug classes with mechanism, examples, side effects and nursing points.', null],
            ['tools.study.microbiology', 'microscope', 'Microbiology reference', 'Common organisms, Gram stain, the diseases they cause and the drug of choice.', null],
            ['tools.study.pathophysiology', 'heart-pulse', 'Pathophysiology flowcharts', 'Shock, DKA, MI, sepsis and more, one step at a time.', null],
            ['tools.study.anatomy', 'scan', '3D anatomy', 'Turn and zoom body models to see how structures sit together.', null],
        ],
        'Plan and focus' => [
            ['tools.study.planner', 'calendar', 'Study planner', 'Plan topics for each day of the week and tick them off as you finish.', null],
            ['tools.study.pomodoro', 'timer', 'Pomodoro timer', '25 minutes of focus, 5 minutes of rest. Keeps time even when you switch apps.', null],
        ],
    ];
    if (Route::has('student.streak')) {
        $groups['Plan and focus'][] = ['student.streak', 'zap', 'Study streak', 'See how many days in a row you have studied.', null];
    }
@endphp
<section class="page-body"><div class="container">
    @foreach ($groups as $group => $tools)
        <div class="ts-group">
            <h2 class="ts-group-title">{{ __($group) }}</h2>
            <div class="ts-tools">
                @foreach ($tools as [$route, $ic, $name, $text, $meta])
                    <a href="{{ route($route) }}" class="ts-tool">
                        <span class="ts-tool-ic">{!! icon($ic) !!}</span>
                        <span class="ts-tool-body">
                            <strong>{{ __($name) }}</strong>
                            <span>{{ __($text) }}</span>
                            @if ($meta)<small>{{ $meta }}</small>@endif
                        </span>
                        {!! icon('arrow-right', 'icon ts-tool-go') !!}
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</div></section>
@endsection
