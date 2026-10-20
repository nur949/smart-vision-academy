@extends('layouts.site')
@section('title', 'Certificate verification')
@push('robots')<meta name="robots" content="noindex">@endpush
@section('content')
<section class="page-body"><div class="container" style="max-width:560px">
<div class="sv-block {{ $reg ? 'sv-tint-a' : '' }}">
<h1 style="font-size:1.3rem">Certificate verification</h1>
@if ($reg)
<p>{!! icon('check-circle') !!} Certificate <strong>{{ $reg->certificate_no }}</strong> is valid.</p>
<dl class="sv-factgrid"><div><dt>Name</dt><dd>{{ $reg->name }}</dd></div><div><dt>Training</dt><dd>{{ $reg->training?->title }}</dd></div><div><dt>Issued</dt><dd>{{ local_date($reg->certificate_issued_at, 'd M Y') }}</dd></div></dl>
@else
<p>No valid certificate found for <strong>{{ $no }}</strong>.</p>
@endif
</div></div></section>
@endsection
