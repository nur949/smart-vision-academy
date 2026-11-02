@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.search', ['label' => 'Search by code or disease', 'q' => $q])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty', ['emptyText' => $q !== '' ? 'No code matches your search.' : null])
@else
<div class="table-wrap"><table class="tr-table">
    <thead><tr><th>{{ __('Code') }}</th><th>{{ __('Description') }}</th><th class="tr-hide-sm">{{ __('Chapter') }}</th></tr></thead>
    <tbody>
    @foreach ($entries as $r)
        <tr><td><strong class="tr-code">{{ $r->title }}</strong></td><td>{{ $r->value }}@if ($r->detail_bn)<small class="tr-bn" lang="bn">{{ $r->detail_bn }}</small>@endif</td><td class="tr-hide-sm muted">{{ __($r->group) }}</td></tr>
    @endforeach
    </tbody>
</table></div>
{{ $entries->links() }}
@endif
<p class="tr-foot">{{ __('Codes follow the WHO ICD-10. Hospitals may use more detailed sub-codes.') }}</p>
@endsection
