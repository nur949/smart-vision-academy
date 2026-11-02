@extends('layouts.student')
@section('title', __('Edit diary entry'))
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-toolref.css') }}?v={{ filemtime(public_path('assets/site/mod-toolref.css')) }}">
<script src="{{ asset('assets/site/mod-toolref.js') }}?v={{ filemtime(public_path('assets/site/mod-toolref.js')) }}" defer></script>
@endpush

@section('dash')
<div class="ld-head">
    <div><small><a href="{{ route('student.diary.index') }}">{{ __('My rotation diary') }}</a></small><h1>{{ __('Edit diary entry') }}</h1></div>
    <div class="ld-head-actions">
        <form method="POST" action="{{ route('student.diary.destroy', $entry->id) }}" data-tr-confirm="{{ __('Delete this diary entry? This cannot be undone.') }}">
            @csrf @method('DELETE')
            <button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('trash') !!} {{ __('Delete') }}</button>
        </form>
    </div>
</div>
<div class="panel">
    @include('student.toolref.diary-form', ['action' => route('student.diary.update', $entry->id), 'method' => 'PUT', 'submitLabel' => 'Save changes'])
</div>
@endsection
