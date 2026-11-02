@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.print-bar', ['printIcon' => 'download', 'printLabel' => 'Download PDF', 'printHint' => 'Choose "Save as PDF" in the print window.'])
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Normal lab values (adult)'])
@forelse ($entries->groupBy('group') as $group => $rows)
    <h2 class="tr-h2">{{ __($group ?: 'Other tests') }}</h2>
    <div class="table-wrap"><table class="tr-table">
        <thead><tr><th>{{ __('Test') }}</th><th>{{ __('Normal range') }}</th><th>{{ __('Unit') }}</th><th class="tr-hide-sm">{{ __('What a change means') }}</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr>
                <td><strong>{{ $r->title }}</strong>@if ($r->title_bn)<small class="tr-bn">{{ $r->title_bn }}</small>@endif</td>
                <td class="tr-val">{{ $r->value }}</td>
                <td class="tr-unit">{{ $r->note }}</td>
                <td class="tr-hide-sm">{{ $r->localDetail() }}</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
@empty
    @include('site.toolref.partials.empty')
@endforelse
<p class="tr-foot">{{ __('Ranges differ slightly between laboratories. Always read the range printed on the report.') }}</p>
</div>
@endsection
