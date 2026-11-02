@extends('site.toolref.layout')
@php
    $section = 'clinical';
    $systems = [
        'Neurological' => 'Level of consciousness (AVPU or GCS), orientation, pupils, speech, limb power',
        'Respiratory' => 'Breathing rate and effort, SpO2, cough, sputum, breath sounds, oxygen in use',
        'Cardiovascular' => 'Pulse, blood pressure, capillary refill, skin colour and warmth, oedema',
        'Gastrointestinal' => 'Appetite, diet, nausea or vomiting, abdomen, last bowel action',
        'Genitourinary' => 'Urine output and colour, catheter, pain on passing urine',
        'Skin and wounds' => 'Pressure areas, wounds, drains, IV site, rash',
        'Musculoskeletal and mobility' => 'Walking, aids, fall risk, range of movement',
        'Pain' => 'Site, score 0 to 10, type, what helps',
        'Psychosocial' => 'Mood, worries, family support, sleep',
    ];
@endphp
@section('tool')
@include('site.toolref.partials.print-bar', ['printHint' => 'Fill it on screen or print it blank.'])
<div class="tr-sheet tr-form">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Patient assessment form'])
    <div class="tr-grid3">
        @include('site.toolref.partials.box', ['label' => 'Bed and ward'])
        @include('site.toolref.partials.box', ['label' => 'Age and sex'])
        @include('site.toolref.partials.box', ['label' => 'Date and time', 'bxType' => 'datetime-local'])
    </div>
    <div class="tr-grid2">
        @include('site.toolref.partials.box', ['label' => 'Reason for admission', 'bxRows' => 2])
        @include('site.toolref.partials.box', ['label' => 'Allergies', 'bxRows' => 2])
    </div>
    <h3 class="tr-h3">{{ __('Vital signs') }}</h3>
    <div class="tr-grid6">
        @foreach (['Temperature', 'Pulse', 'Breathing rate', 'Blood pressure', 'SpO2', 'Blood sugar'] as $v)
            @include('site.toolref.partials.box', ['label' => $v])
        @endforeach
    </div>
    <h3 class="tr-h3">{{ __('Head-to-toe assessment') }}</h3>
    <div class="tr-grid2">
        @foreach ($systems as $name => $hint)
            @include('site.toolref.partials.box', ['label' => $name, 'bxRows' => 3, 'bxHint' => $hint])
        @endforeach
    </div>
    <div class="tr-grid2">
        @include('site.toolref.partials.box', ['label' => 'Main nursing problems found', 'bxRows' => 3])
        @include('site.toolref.partials.box', ['label' => 'Action taken and reported to', 'bxRows' => 3])
    </div>
    <p class="tr-sign">{{ __('Assessed by') }}: ____________________ &nbsp; {{ __('Signature') }}: ____________________</p>
</div>
@endsection
