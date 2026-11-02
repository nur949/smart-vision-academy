@extends('site.toolref.layout')
@php
    $title = $leaflet->title;
    $text = $leaflet->summary;
    $section = 'clinical';
    $midCrumbs = ['Patient education leaflets in Bangla' => route('tools.clinical.show', 'leaflets')];
    $ld = ['@type' => 'MedicalWebPage', 'inLanguage' => 'bn', 'audience' => ['@type' => 'PeopleAudience', 'audienceType' => 'Patients and families'], 'dateModified' => optional($leaflet->updated_at)->toAtomString()];
@endphp
@section('tool')
@include('site.toolref.partials.print-bar', ['printLabel' => 'Print leaflet'])
<div class="tr-detail">
<article class="tr-sheet tr-leaflet" lang="bn">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Patient information'])
    <h2 class="tr-leaflet-title">{{ $leaflet->title }}</h2>
    @if ($leaflet->summary)<p class="tr-leaflet-sum">{{ $leaflet->summary }}</p>@endif
    @if ($leaflet->body)<div class="prose">{!! $leaflet->body !!}</div>@endif
    <p class="tr-foot">{{ setting('site_name', 'Smart Vision Academy') }} · {{ setting('phone') }}</p>
</article>
@if ($others->isNotEmpty())
<aside class="no-print">
    <h2 class="tr-h2">{{ __('Other leaflets') }}</h2>
    <ul class="tr-side">@foreach ($others as $o)<li><a href="{{ $o->url() }}" lang="bn">{{ $o->title }}</a></li>@endforeach</ul>
</aside>
@endif
</div>
@endsection
