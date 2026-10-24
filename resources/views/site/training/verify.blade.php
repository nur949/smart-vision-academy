@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Certificate verification'))
@push('robots')<meta name="robots" content="noindex">@endpush
@section('content')
<section class="page-body"><div class="container" style="max-width:560px">
<div class="sv-block {{ $reg ? 'sv-tint-a' : '' }}">
<h1 style="font-size:1.3rem">{{ __('Certificate verification') }}</h1>
@if ($reg)
<p>{!! icon('check-circle') !!} {!! __('Certificate :no is valid.', ['no' => '<strong>'.e($reg->certificate_no).'</strong>']) !!}</p>
<dl class="sv-factgrid"><div><dt>{{ __('Name') }}</dt><dd>{{ $reg->name }}</dd></div><div><dt>{{ __('Training') }}</dt><dd>{{ $reg->training?->title }}</dd></div><div><dt>{{ __('Issued') }}</dt><dd>{{ local_date($reg->certificate_issued_at, 'd M Y') }}</dd></div></dl>
@else
<p>{!! __('No valid certificate found for :no.', ['no' => '<strong>'.e($no).'</strong>']) !!}</p>
@endif
</div></div></section>
@endsection
