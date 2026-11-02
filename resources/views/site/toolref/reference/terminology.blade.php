@extends('site.toolref.layout')
@php
    $studyNote = true;
    $ld = ['mainEntity' => ['@type' => 'DefinedTermSet', 'name' => __('Medical terminology dictionary'), 'inLanguage' => ['en', 'bn']]];
@endphp
@section('tool')
@include('site.toolref.partials.search', ['label' => 'Search in English or Bangla', 'q' => $q])
@if ($entries->isEmpty())
    @include('site.toolref.partials.empty', ['emptyText' => $q !== '' ? 'No term matches your search. Try a shorter word.' : null])
@else
<dl class="tr-terms">
@foreach ($entries as $r)
    <div class="tr-term">
        <dt><span lang="en">{{ $r->title }}</span><span class="tr-sep" aria-hidden="true">/</span><span lang="bn">{{ $r->title_bn }}</span>@if ($r->group)<span class="tr-tag">{{ __($r->group) }}</span>@endif</dt>
        <dd><span lang="en">{{ $r->detail }}</span>@if ($r->detail_bn)<span lang="bn" class="tr-bn">{{ $r->detail_bn }}</span>@endif</dd>
    </div>
@endforeach
</dl>
{{ $entries->links() }}
@endif
@endsection
