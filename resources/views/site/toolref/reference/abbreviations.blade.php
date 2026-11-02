@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.search', ['label' => 'Search an abbreviation or meaning', 'q' => $q])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty', ['emptyText' => $q !== '' ? 'No abbreviation matches your search.' : null])
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Abbreviation') }}</th><th>{{ __('Meaning') }}</th><th>{{ __('Bangla') }}</th><th class="tr-hide-sm">{{ __('Category') }}</th></tr></thead>
    <tbody>
    @foreach ($entries as $r)
        <tr><td><strong class="tr-code">{{ $r->title }}</strong></td>
            <td>{{ $r->value }}@if ($r->note)<small class="tr-warn">{!! icon('alert') !!} {{ $r->note }}</small>@endif</td>
            <td lang="bn">{{ $r->detail_bn }}</td>
            <td class="tr-hide-sm muted">{{ __($r->group) }}</td></tr>
    @endforeach
    </tbody>
</table></div>
{{ $entries->links() }}
@endif
@endsection
