@extends('layouts.student')
@section('title', __('My care plans'))
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-toolref.css') }}?v={{ filemtime(public_path('assets/site/mod-toolref.css')) }}">
@endpush

@section('dash')
<div class="ld-head">
    <div><small>{{ __('Clinical practice') }}</small><h1>{{ __('My care plans') }}</h1></div>
    <div class="ld-head-actions"><a href="{{ route('student.careplans.create') }}" class="tbtn tbtn-purple">{!! icon('plus') !!} {{ __('New care plan') }}</a></div>
</div>

<section class="lc-block">
    @forelse ($plans as $p)
        <div class="lc-row">
            <span class="lc-l-ic">{!! icon('clipboard') !!}</span>
            <div class="lc-row-t">
                <strong><a href="{{ route('student.careplans.edit', $p->id) }}">{{ $p->title }}</a></strong>
                <small>@if ($p->patient_summary){{ $p->patient_summary }} · @endif{{ __('Updated :time', ['time' => local_date($p->updated_at, 'd M Y, h:i A')]) }}</small>
            </div>
            <a href="{{ route('student.careplans.edit', $p->id) }}" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Open') }}</a>
        </div>
    @empty
        <p class="lc-empty">{{ __('You have not saved a care plan yet. Build one with the care plan builder and save it here.') }}</p>
    @endforelse
</section>
{{ $plans->links() }}
<p class="tr-cross"><a href="{{ route('tools.reference.show', 'nursing-diagnoses') }}">{{ __('Nursing diagnosis library') }}</a> <a href="{{ route('tools.clinical') }}">{{ __('Clinical practice templates') }}</a></p>
@endsection
