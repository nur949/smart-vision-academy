@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-sheet">
@include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Common antibiotic chart'])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty')
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Antibiotic') }}</th><th>{{ __('Common uses') }}</th><th class="tr-hide-sm">{{ __('Main side effects') }}</th><th>{{ __('Nursing points') }}</th></tr></thead>
    <tbody>
    @foreach ($entries as $r)
        <tr>
            <td><strong>{{ $r->title }}</strong><small class="muted">{{ $r->group }}</small></td>
            <td>{{ $r->value }}</td>
            <td class="tr-hide-sm">{{ $r->detail }}</td>
            <td>{{ is_bn() && $r->detail_bn ? $r->detail_bn : $r->note }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endif
<p class="tr-foot">{{ __('Give antibiotics on time, complete the course and ask about allergies before the first dose.') }}</p>
</div>
@endsection
