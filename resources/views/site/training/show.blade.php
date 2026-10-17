@extends('layouts.site')
@section('title', $training->meta_title ?: $training->title)
@section('description', $training->meta_description ?: $training->excerpt)
@section('og_image', media($training->image) ?? '')

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Training' => route('trainings.index'), $training->title => null], 'kicker' => 'Professional training', 'title' => $training->title, 'text' => $training->excerpt])

<section class="page-body">
    <div class="container cart-layout">
        <div>
            <div class="fact-grid content-block">
                <div class="fact"><small>Starts</small><strong>{{ $training->starts_at ? dhaka_time($training->starts_at) : 'To be announced' }}</strong></div>
                <div class="fact"><small>Schedule</small><strong>{{ $training->schedule ?: '-' }}</strong></div>
                <div class="fact"><small>{{ $training->mode === 'online' ? 'Platform' : 'Venue' }}</small><strong>{{ $training->mode === 'online' ? ($training->platform ?: 'Online') : ($training->venue ?: '-') }}</strong></div>
                <div class="fact"><small>Fee</small><strong>{{ (float) $training->fee > 0 ? money($training->fee) : 'Free' }}</strong></div>
                <div class="fact"><small>Seats left</small><strong>{{ $training->seatsLeft() ?? 'Open' }}</strong></div>
                <div class="fact"><small>Register by</small><strong>{{ $training->registration_deadline ? dhaka_date($training->registration_deadline) : 'Until full' }}</strong></div>
            </div>
            @if ($training->image)<img src="{{ media($training->image) }}" alt="{{ $training->title }}" style="border-radius:22px" class="mb-3">@endif
            @if ($training->outcomes)<div class="content-block"><h2>What you will learn</h2><ul class="include-list">@foreach ($training->outcomes as $o)<li>{!! icon('check-circle') !!} {{ $o }}</li>@endforeach</ul></div>@endif
            @if ($training->description)<div class="content-block"><h2>Details</h2><div class="prose">{!! $training->description !!}</div></div>@endif
            @if ($training->trainer)
                <div class="content-block">
                    <h2>Trainer</h2>
                    <div class="instructor-card">
                        <span class="pic">@if ($training->trainer_photo)<img src="{{ media($training->trainer_photo) }}" alt="{{ $training->trainer }}">@else{{ initials($training->trainer) }}@endif</span>
                        <div><strong style="color:var(--ink)">{{ $training->trainer }}</strong><p class="small muted mb-0 mt-1">{{ $training->trainer_bio }}</p></div>
                    </div>
                </div>
            @endif
        </div>
        <aside>
            @if ($mine)
                <div class="summary-card mb-3"><h3>You are registered</h3><p class="mb-0">Registration <strong>{{ $mine->registration_no }}</strong> · {{ \App\Models\TrainingRegistration::STATUSES[$mine->status] ?? $mine->status }}</p></div>
            @endif
            @if ($training->resource_file)
                <div class="summary-card mb-3">
                    <h3>{!! icon('download') !!} Training resources</h3>
                    @if ($mine && in_array($mine->status, ['approved', 'attended'], true))
                        <a href="{{ route('trainings.resources', $training->slug) }}" class="btn btn-primary btn-block">Download resources</a>
                    @else
                        <p class="small muted">For confirmed participants. Enter your registration number and mobile.</p>
                        <form method="GET" action="{{ route('trainings.resources', $training->slug) }}">
                            <div class="field"><input class="input" name="reg" placeholder="SVA-TR-26-00001" required style="text-transform:uppercase"></div>
                            <div class="field"><input class="input" name="phone" placeholder="01XXXXXXXXX" required inputmode="tel"></div>
                            <button class="btn btn-outline btn-block">Download</button>
                        </form>
                    @endif
                </div>
            @endif
            @if ($training->isOpen())
                <form method="POST" action="{{ route('trainings.register', $training->slug) }}" enctype="multipart/form-data" class="form-card">
                    @csrf
                    <h2 style="font-size:1.25rem">Register</h2>
                    @include('site.partials.errors')
                    <div class="field"><label for="t_name">Full name <span class="req">*</span></label><input class="input" id="t_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required></div>
                    <div class="field"><label for="t_phone">Mobile <span class="req">*</span></label><input class="input" id="t_phone" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel"></div>
                    <div class="field"><label for="t_email">Email</label><input type="email" class="input" id="t_email" name="email" value="{{ old('email', auth()->user()?->email) }}"></div>
                    <div class="field"><label for="t_org">Organization</label><input class="input" id="t_org" name="organization" value="{{ old('organization', auth()->user()?->institution) }}"></div>
                    <div class="field"><label for="t_des">Designation</label><input class="input" id="t_des" name="designation" value="{{ old('designation') }}"></div>
                    @if ((float) $training->fee > 0 && $methods->isNotEmpty())
                        <span class="label-text">Payment of {{ money($training->fee) }}</span>
                        @include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $training->fee])
                    @endif
                    <div class="field"><label for="t_note">Note</label><textarea class="textarea" id="t_note" name="note" rows="2" style="min-height:60px">{{ old('note') }}</textarea></div>
                    <button class="btn btn-accent btn-block btn-lg">Submit registration</button>
                </form>
            @else
                <div class="summary-card"><h3>Registration closed</h3><p class="muted small mb-0">This programme is full or the deadline has passed.</p></div>
            @endif
        </aside>
    </div>
</section>
@endsection
