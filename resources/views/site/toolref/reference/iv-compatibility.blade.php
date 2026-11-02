@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'IV fluid compatibility table'])
<ul class="tr-legend">
    @foreach (\App\Models\ReferenceEntry::IV_STATUSES as $k => $l)<li class="iv-{{ $k }}"><span class="tr-pill-dot"></span>{{ __($l) }}</li>@endforeach
</ul>
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty')
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Drug') }}</th><th>{{ __('With') }}</th><th>{{ __('Compatibility') }}</th><th>{{ __('Note') }}</th></tr></thead>
    <tbody>
    @foreach ($entries as $r)
        <tr class="iv-{{ $r->group }}">
            <td><strong>{{ $r->title }}</strong></td>
            <td>{{ $r->value }}</td>
            <td><span class="tr-status">{{ __(\App\Models\ReferenceEntry::IV_STATUSES[$r->group] ?? $r->group) }}</span></td>
            <td>{{ $r->localDetail() }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
<p class="tr-foot">{{ __('When in doubt, do not mix. Use a separate line or flush with 0.9% sodium chloride, and ask the pharmacist.') }}</p>
</div>
@endsection
