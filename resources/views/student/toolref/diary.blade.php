@extends('layouts.student')
@section('title', __('My rotation diary'))
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-toolref.css') }}?v={{ filemtime(public_path('assets/site/mod-toolref.css')) }}">
<script src="{{ asset('assets/site/mod-toolref.js') }}?v={{ filemtime(public_path('assets/site/mod-toolref.js')) }}" defer></script>
@endpush

@section('dash')
<div class="ld-head">
    <div><small>{{ __('Clinical practice') }}</small><h1>{{ __('My rotation diary') }}</h1></div>
    <div class="ld-head-actions"><span class="lc-chip">{{ __(':d entries across :w wards', ['d' => num((int) $totals?->days), 'w' => num((int) $totals?->wards)]) }}</span></div>
</div>

<details class="panel tr-diary-add" @if ($errors->any() || $entries->isEmpty()) open @endif>
    <summary><strong>{!! icon('plus') !!} {{ __('Add today\'s entry') }}</strong></summary>
    @include('student.toolref.diary-form', ['action' => route('student.diary.store'), 'method' => 'POST', 'submitLabel' => 'Save entry'])
</details>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Entries') }}</h2></div>
    @forelse ($entries as $e)
        <article class="tr-entry">
            <div class="tr-entry-date"><b>{{ local_date($e->entry_date, 'd') }}</b><small>{{ local_date($e->entry_date, 'M Y') }}</small></div>
            <div class="tr-entry-body">
                <p class="tr-entry-meta">{{ collect([$e->ward, $e->hospital, $e->shift ? __(\App\Models\RotationDiaryEntry::SHIFTS[$e->shift] ?? $e->shift) : null])->filter()->implode(' · ') }}</p>
                <p class="tr-pre">{{ $e->activities }}</p>
                @if ($e->skills)<p class="tr-pre"><b>{{ __('Skills practised:') }}</b> {{ $e->skills }}</p>@endif
                @if ($e->reflection)<p class="tr-pre"><b>{{ __('Reflection:') }}</b> {{ $e->reflection }}</p>@endif
                @if ($e->supervisor)<p class="muted small">{{ __('Supervisor:') }} {{ $e->supervisor }}</p>@endif
            </div>
            <a href="{{ route('student.diary.edit', $e->id) }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('edit') !!} <span class="sr-only">{{ __('Edit') }}</span></a>
        </article>
    @empty
        <p class="lc-empty">{{ __('No entries yet. Add your first one after your next shift.') }}</p>
    @endforelse
</section>
{{ $entries->links() }}
@endsection
