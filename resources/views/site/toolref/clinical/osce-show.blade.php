@extends('site.toolref.layout')
@php
    $title = $checklist->title;
    $text = $checklist->description ?: __('OSCE skills checklist');
    $section = 'clinical';
    $midCrumbs = ['OSCE skills checklists' => route('tools.clinical.show', 'osce')];
    $steps = array_values(array_filter((array) $checklist->steps, 'strlen'));
    $ld = ['@type' => 'HowTo', 'name' => $checklist->title, 'step' => array_map(fn ($s, $i) => ['@type' => 'HowToStep', 'position' => $i + 1, 'text' => $s], $steps, array_keys($steps))];
@endphp
@section('tool')
<div class="tr-detail">
<div class="tr-sheet tr-osce" x-data="trOsce">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => $checklist->title])
    <div class="tr-score no-print" aria-live="polite">
        <div><b x-text="scoreText"></b> <span class="muted">{{ __('steps done correctly') }}</span></div>
        <div class="tr-bar"><span :style="barStyle"></span></div>
    </div>
    <ol class="tr-osce-list">
    @foreach ($steps as $i => $step)
        <li><label><input type="checkbox" @change="tally"><span class="tr-n">{{ num($i + 1) }}</span><span>{{ $step }}</span></label></li>
    @endforeach
    </ol>
    <p class="tr-sign">{{ __('Examiner') }}: ____________________ &nbsp; {{ __('Score') }}: ______ / {{ num(count($steps)) }} &nbsp; {{ __('Date') }}: ____________</p>
    <div class="tr-actions no-print">
        <button type="button" class="btn btn-outline" @click="reset">{!! icon('refresh') !!} {{ __('Start again') }}</button>
        <button type="button" class="btn btn-outline" data-tr-print>{!! icon('printer') !!} {{ __('Print checklist') }}</button>
    </div>
</div>
@if ($others->isNotEmpty())
<aside class="no-print">
    <h2 class="tr-h2">{{ __('More skills') }}</h2>
    <ul class="tr-side">@foreach ($others as $o)<li><a href="{{ $o->url() }}">{{ $o->title }}</a></li>@endforeach</ul>
</aside>
@endif
</div>
@endsection
