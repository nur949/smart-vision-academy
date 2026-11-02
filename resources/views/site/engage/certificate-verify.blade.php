@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Certificate verification'))
@push('robots')<meta name="robots" content="noindex">@endpush
@section('content')
<section class="page-body"><div class="container" style="max-width:560px">
<div class="sv-block sv-tint-a">
<h1 style="font-size:1.3rem">{{ __('Certificate verification') }}</h1>
<p>{!! icon('check-circle') !!} {!! __('Certificate :no is valid.', ['no' => '<strong>'.e($cert->number).'</strong>']) !!}</p>
<dl class="sv-factgrid"><div><dt>{{ __('Name') }}</dt><dd>{{ $cert->name }}</dd></div><div><dt>{{ __('Course') }}</dt><dd>{{ $cert->course?->title }}</dd></div><div><dt>{{ __('Issued') }}</dt><dd>{{ local_date($cert->issued_at, 'd M Y') }}</dd></div></dl>
</div></div></section>
@endsection
