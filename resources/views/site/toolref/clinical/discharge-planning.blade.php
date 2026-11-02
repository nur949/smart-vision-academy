@extends('site.toolref.layout')
@php
    $section = 'clinical';
    $checks = [
        'Discharge order written and signed',
        'Medicines explained: name, dose, time and for how long',
        'Patient or family can show how to take or give the medicines',
        'Wound care or dressing plan explained',
        'Diet and activity advice given',
        'Warning signs explained and when to come back',
        'Follow-up date, place and tests written down',
        'IV cannula and catheter removed, sites checked',
        'Reports, X-rays and discharge summary handed over',
        'Patient education leaflet given',
    ];
@endphp
@section('tool')
@include('site.toolref.partials.print-bar', ['printHint' => 'Fill it on screen or print it blank.'])
<div class="tr-sheet tr-form">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Discharge planning'])
    <div class="tr-grid3">
        @include('site.toolref.partials.box', ['label' => 'Bed and ward'])
        @include('site.toolref.partials.box', ['label' => 'Admission date', 'bxType' => 'date'])
        @include('site.toolref.partials.box', ['label' => 'Planned discharge date', 'bxType' => 'date'])
    </div>
    <div class="tr-grid2">
        @include('site.toolref.partials.box', ['label' => 'Diagnosis and procedures done', 'bxRows' => 2])
        @include('site.toolref.partials.box', ['label' => 'Who will care at home', 'bxRows' => 2])
    </div>
    <h3 class="tr-h3">{{ __('Medicines to take home') }}</h3>
    <div class="table-wrap"><table class="tr-table tr-grid-table">
        <thead><tr><th>{{ __('Medicine') }}</th><th>{{ __('Dose') }}</th><th>{{ __('When') }}</th><th>{{ __('How long') }}</th></tr></thead>
        <tbody>@for ($i = 0; $i < 5; $i++)<tr>@foreach (['Medicine', 'Dose', 'When', 'How long'] as $col)<td><input class="input" aria-label="{{ __($col) }}"></td>@endforeach</tr>@endfor</tbody>
    </table></div>
    <div class="tr-grid2">
        @include('site.toolref.partials.box', ['label' => 'Warning signs: come back at once if', 'bxRows' => 3])
        @include('site.toolref.partials.box', ['label' => 'Follow-up: date, place, tests', 'bxRows' => 3])
    </div>
    <h3 class="tr-h3">{{ __('Before the patient leaves') }}</h3>
    <ul class="tr-checklist">
        @foreach ($checks as $i => $c)<li><label><input type="checkbox"><span>{{ __($c) }}</span></label></li>@endforeach
    </ul>
    <p class="tr-sign">{{ __('Nurse') }}: ____________________ &nbsp; {{ __('Patient or carer') }}: ____________________ &nbsp; {{ __('Date') }}: ____________</p>
</div>
@endsection
