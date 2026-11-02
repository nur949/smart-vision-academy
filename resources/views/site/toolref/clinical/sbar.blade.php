@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
@include('site.toolref.partials.print-bar', ['printHint' => 'Fill it on screen or print it blank.'])
<div class="tr-sheet tr-form">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'SBAR communication'])
    <div class="tr-grid3">
        @include('site.toolref.partials.box', ['label' => 'Your name and ward'])
        @include('site.toolref.partials.box', ['label' => 'Patient (bed number, age, sex)'])
        @include('site.toolref.partials.box', ['label' => 'Date and time', 'bxType' => 'datetime-local'])
    </div>
    <div class="tr-sbar">
        <div class="tr-sbar-row"><span class="tr-sbar-l">S</span><div>@include('site.toolref.partials.box', ['label' => 'Situation: what is happening now?', 'bxRows' => 3, 'bxHint' => 'I am calling about bed 12. Her blood pressure has dropped to 84/50 in the last hour.'])</div></div>
        <div class="tr-sbar-row"><span class="tr-sbar-l">B</span><div>@include('site.toolref.partials.box', ['label' => 'Background: what led to this?', 'bxRows' => 3, 'bxHint' => 'Admitted yesterday with dengue, day 4 of fever. Platelets 45,000 this morning.'])</div></div>
        <div class="tr-sbar-row"><span class="tr-sbar-l">A</span><div>@include('site.toolref.partials.box', ['label' => 'Assessment: what do you think the problem is?', 'bxRows' => 3, 'bxHint' => 'Pulse 118, cold hands, passed little urine. I think she may be going into shock.'])</div></div>
        <div class="tr-sbar-row"><span class="tr-sbar-l">R</span><div>@include('site.toolref.partials.box', ['label' => 'Recommendation: what do you need?', 'bxRows' => 3, 'bxHint' => 'Please come and see her now. Should I start the IV fluid bolus?'])</div></div>
    </div>
    <div class="tr-grid2">
        @include('site.toolref.partials.box', ['label' => 'Doctor or person informed'])
        @include('site.toolref.partials.box', ['label' => 'Orders received and read back'])
    </div>
</div>
<div class="tr-tips no-print">
    <h2 class="tr-h2">{{ __('Tips for a good SBAR call') }}</h2>
    <ul class="tr-points">
        <li>{{ __('Have the chart, latest vital signs and drug sheet in front of you before you call.') }}</li>
        <li>{{ __('Say your name, role and ward first.') }}</li>
        <li>{{ __('Keep the situation to one or two sentences.') }}</li>
        <li>{{ __('Read back every verbal order and write it down with the time.') }}</li>
    </ul>
</div>
@endsection
