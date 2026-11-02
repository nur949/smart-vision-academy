@extends('layouts.student')
@section('title', $plan->exists ? $plan->title : __('New care plan'))
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-toolref.css') }}?v={{ filemtime(public_path('assets/site/mod-toolref.css')) }}">
<script src="{{ asset('assets/site/mod-toolref.js') }}?v={{ filemtime(public_path('assets/site/mod-toolref.js')) }}" defer></script>
@endpush

@section('dash')
<div class="ld-head no-print">
    <div><small><a href="{{ route('student.careplans.index') }}">{{ __('My care plans') }}</a></small><h1>{{ $plan->exists ? $plan->title : __('New care plan') }}</h1></div>
    @if ($plan->exists)
        <div class="ld-head-actions">
            <form method="POST" action="{{ route('student.careplans.destroy', $plan->id) }}" data-tr-confirm="{{ __('Delete this care plan? This cannot be undone.') }}">
                @csrf @method('DELETE')
                <button class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('trash') !!} {{ __('Delete') }}</button>
            </form>
        </div>
    @endif
</div>
<div class="panel tr-panel-stu">
    @include('site.toolref.partials.careplan', [
        'action' => $plan->exists ? route('student.careplans.update', $plan->id) : route('student.careplans.store'),
        'method' => $plan->exists ? 'PUT' : 'POST',
        'submitLabel' => $plan->exists ? 'Save changes' : 'Save care plan',
    ])
</div>
@endsection
