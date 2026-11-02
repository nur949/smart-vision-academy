@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
@include('site.toolref.partials.search', ['label' => 'Search by generic name, brand or class', 'q' => $q])
@if ($drugs->isEmpty())
    @include('site.toolref.partials.empty', ['emptyText' => $q !== '' ? 'No drug matches your search. Try the generic name.' : null])
@else
<ul class="tr-rows">
@foreach ($drugs as $d)
    <li><a href="{{ $d->url() }}" class="tr-row">
        <span class="tr-row-t"><strong>{{ $d->generic_name }}</strong>@if ($d->drug_class)<span class="tr-tag">{{ $d->drug_class }}</span>@endif
        @if ($d->uses)<small>{{ \Illuminate\Support\Str::limit($d->uses, 120) }}</small>@endif
        @if ($d->brand_examples)<small class="muted">{{ __('Brands:') }} {{ $d->brand_examples }}</small>@endif</span>
        {!! icon('chevron-right', 'icon tr-go') !!}
    </a></li>
@endforeach
</ul>
{{ $drugs->links() }}
@endif
<p class="tr-cross">{!! icon('alert') !!} <span>{{ __('Giving more than one drug?') }}</span> <a href="{{ route('tools.reference.show', 'drug-interactions') }}">{{ __('Check interactions') }}</a></p>
@endsection
