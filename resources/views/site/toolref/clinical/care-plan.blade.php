@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
<p class="tr-lede">{{ __('Work through the six steps of the nursing process. The preview below the form is what prints. Use a patient summary without names.') }}</p>
@include('site.toolref.partials.careplan', [
    'plan' => null,
    'action' => auth()->check() ? route('student.careplans.store') : null,
    'submitLabel' => 'Save to my account',
])
@auth<p class="tr-cross no-print">{!! icon('clipboard') !!} <a href="{{ route('student.careplans.index') }}">{{ __('My care plans') }}</a></p>@endauth
@endsection
