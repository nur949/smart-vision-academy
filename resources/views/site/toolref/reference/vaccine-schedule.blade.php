@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'EPI vaccine schedule, Bangladesh'])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty')
@else
<ol class="tr-timeline">
@foreach ($entries->groupBy('group') as $age => $rows)
    <li>
        <span class="tr-age">{{ __($age) }}</span>
        <ul>
        @foreach ($rows as $r)
            <li><strong>{{ $r->localTitle() }}</strong><span class="tr-val">{{ $r->value }}</span><small>{{ $r->localDetail() }}</small></li>
        @endforeach
        </ul>
    </li>
@endforeach
</ol>
@endif
<p class="tr-foot">{{ __('Source: national EPI schedule of the Directorate General of Health Services. Check the current EPI guideline, as schedules and sites can change.') }}</p>
</div>
@endsection
