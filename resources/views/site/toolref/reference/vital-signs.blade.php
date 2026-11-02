@extends('site.toolref.layout')
@php
    $studyNote = true;
    $signs = collect($entries->first()?->pairs() ?? [])->pluck('label')->all();
@endphp
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Vital signs by age'])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty')
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Age') }}</th>@foreach ($signs as $s)<th>{{ __($s) }}</th>@endforeach</tr></thead>
    <tbody>
    @foreach ($entries as $r)
        @php($vals = collect($r->pairs())->pluck('value', 'label'))
        <tr>
            <td><strong>{{ $r->localTitle() }}</strong></td>
            @foreach ($signs as $s)<td class="tr-val">{{ $vals[$s] ?? '' }}</td>@endforeach
        </tr>
    @endforeach
    </tbody>
</table></div>
<h2 class="tr-h2">{{ __('Points to remember') }}</h2>
<ul class="tr-points">
@foreach ($entries as $r)@if ($r->localDetail())<li><strong>{{ $r->localTitle() }}:</strong> {{ $r->localDetail() }}</li>@endif @endforeach
</ul>
@endif
</div>
@endsection
