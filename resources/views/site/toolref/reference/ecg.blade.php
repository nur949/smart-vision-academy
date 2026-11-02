@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Normal ECG pattern'])
<figure class="tr-ecg">
    <svg viewBox="0 0 640 220" role="img" aria-labelledby="ecg-t ecg-d" preserveAspectRatio="xMidYMid meet">
        <title id="ecg-t">{{ __('One normal heartbeat on an ECG') }}</title>
        <desc id="ecg-d">{{ __('A P wave, then the QRS complex, then the T wave, with the PR interval, QRS width, ST segment and QT interval marked.') }}</desc>
        <defs>
            <pattern id="ecg-small" width="8" height="8" patternUnits="userSpaceOnUse"><path d="M8 0H0V8" class="g1"/></pattern>
            <pattern id="ecg-big" width="40" height="40" patternUnits="userSpaceOnUse"><rect width="40" height="40" fill="url(#ecg-small)"/><path d="M40 0H0V40" class="g2"/></pattern>
        </defs>
        <rect x="0" y="0" width="640" height="220" fill="url(#ecg-big)"/>
        <path class="trace" d="M0 140 H80 C92 140 96 122 110 122 C124 122 128 140 140 140 H176 L184 150 L200 40 L214 170 L224 140 H272 C292 140 300 104 326 104 C352 104 360 140 380 140 H400 C408 140 410 132 418 132 C426 132 428 140 436 140 H640"/>
        <g class="lbl">
            <text x="104" y="114">P</text><text x="176" y="166">Q</text><text x="203" y="34">R</text><text x="216" y="186">S</text><text x="320" y="96">T</text><text x="413" y="124">U</text>
        </g>
        <g class="dim">
            <path d="M88 196 H184"/><path d="M88 190 V202 M184 190 V202"/><text x="136" y="214">PR 0.12 to 0.20 s</text>
            <path d="M184 22 H224"/><path d="M184 16 V28 M224 16 V28"/><text x="204" y="12">QRS &lt; 0.12 s</text>
            <path d="M224 70 H272" class="st"/><text x="248" y="62">ST</text>
            <path d="M184 52 H382" class="qt"/><text x="300" y="48">QT</text>
        </g>
    </svg>
    <figcaption>{{ __('One small square is 0.04 s and one large square is 0.20 s at 25 mm/s.') }}</figcaption>
</figure>
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty')
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Wave or interval') }}</th><th>{{ __('Normal value') }}</th><th>{{ __('What it shows') }}</th><th class="tr-hide-sm">{{ __('When it is abnormal') }}</th></tr></thead>
    <tbody>
    @foreach ($entries as $r)
        <tr><td><strong>{{ $r->title }}</strong>@if ($r->title_bn)<small class="tr-bn">{{ $r->title_bn }}</small>@endif</td><td class="tr-val">{{ $r->value }}</td><td>{{ $r->localDetail() }}</td><td class="tr-hide-sm">{{ $r->note }}</td></tr>
    @endforeach
    </tbody>
</table></div>
@endif
</div>
@endsection
