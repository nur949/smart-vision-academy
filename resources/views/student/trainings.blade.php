@extends('layouts.student')
@section('title', __('My trainings'))
@section('dash')
<div class="dash-head"><h1>{{ __('My trainings') }}</h1><a href="{{ route('trainings.index') }}" class="btn btn-outline">{{ __('Browse training') }}</a></div>
@forelse ($registrations as $r)
<section class="lc-block">
<div class="lc-block-head"><h2>{{ $r->training?->title }}</h2><span class="tr-badge {{ $r->status === 'approved' || $r->status === 'attended' ? 'open' : '' }}">{{ __(\App\Models\TrainingRegistration::STATUSES[$r->status] ?? $r->status) }}</span></div>
<p class="small muted">{{ $r->registration_no }}@if ($r->kind === 'interest') · {{ __('Interest only') }}@endif @if ($r->amount > 0) · {{ money($r->amount) }}@endif</p>
@if ($r->training?->starts_at)<p>{!! icon('calendar') !!} {{ local_date($r->training->starts_at, 'l, d M Y, h:i A') }}@if ($r->training->schedule) · {{ $r->training->schedule }}@endif</p>@endif
@if ($r->training?->venue)<p>{!! icon('map-pin') !!} {{ $r->training->venue }}</p>@endif
@if (in_array($r->status, ['correction', 'rejected'], true) && $r->admin_note)<div class="alert alert-warn">{{ $r->admin_note }}</div>@endif
<div class="sv-actions">
@if ($r->status === 'correction')<a href="{{ $r->training->url() }}#register" class="tbtn tbtn-red tbtn-sm">{{ __('Fix and resubmit') }}</a>@endif
@if (in_array($r->status, ['approved', 'attended'], true) && $r->training?->resource_file)<a href="{{ route('trainings.resources', [$r->training->slug, 'reg' => $r->registration_no, 'phone' => $r->phone]) }}" class="tbtn tbtn-ghostdark tbtn-sm">{!! icon('download') !!} {{ __('Materials') }}</a>@endif
@if ($r->status === 'attended' && $r->certificate_no)<a href="{{ route('student.trainings.certificate', $r) }}" class="tbtn tbtn-green tbtn-sm">{!! icon('award') !!} {{ __('Certificate') }}</a>@endif
<a href="{{ $r->training?->url() }}" class="tbtn tbtn-ghostdark tbtn-sm">{{ __('Training page') }}</a>
</div>
</section>
@empty
<div class="lc-block ll-soon">{!! icon('award') !!}<h3>{{ __('No trainings yet') }}</h3><p><a href="{{ route('trainings.index') }}">{{ __('See upcoming trainings') }}</a></p></div>
@endforelse
@endsection
