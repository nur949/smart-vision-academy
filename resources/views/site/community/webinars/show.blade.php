@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $webinar->meta_title ?: $webinar->title)
@section('description', $webinar->meta_description ?: ($webinar->excerpt ?: __('Free weekly webinar by Smart Vision Academy.')))
@php
    $me = auth()->user();
    $embed = $webinar->recording_url ? video_embed($webinar->recording_url) : null;
    $ld = array_filter([
        '@'.'context' => 'https://schema.org', '@type' => 'Event', 'name' => $webinar->title,
        'description' => $webinar->excerpt, 'startDate' => $webinar->starts_at->toIso8601String(), 'endDate' => $webinar->endsAt()->toIso8601String(),
        'eventAttendanceMode' => 'https://schema.org/OnlineEventAttendanceMode', 'eventStatus' => 'https://schema.org/EventScheduled',
        'location' => ['@type' => 'VirtualLocation', 'url' => $webinar->url()],
        'organizer' => ['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy'), 'url' => url('/')],
        'performer' => $webinar->speaker_name ? ['@type' => 'Person', 'name' => $webinar->speaker_name] : null,
        'isAccessibleForFree' => true,
    ]);
@endphp
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Webinars' => route('webinars.index'), plain($webinar->title) => null], 'title' => plain($webinar->title), 'text' => $webinar->excerpt])
<section class="page-body"><div class="container detail-layout cm-wb-detail">
<article>
    @if ($embed)
        <div class="cm-player"><iframe src="{{ $embed }}" title="{{ $webinar->title }}" allowfullscreen allow="encrypted-media; picture-in-picture" loading="lazy"></iframe></div>
    @endif
    @if ($webinar->description)<div class="prose">{!! $webinar->description !!}</div>@endif
    @if ($webinar->speaker_name)
        <div class="cm-speaker cm-speaker-lg">
            <span class="cm-av">@if ($webinar->speaker_photo)<img src="{{ media($webinar->speaker_photo) }}" alt="{{ $webinar->speaker_name }}" loading="lazy">@else{{ initials($webinar->speaker_name) }}@endif</span>
            <span><small>{{ __('Speaker') }}</small><strong>{{ $webinar->speaker_name }}</strong>@if ($webinar->speaker_title)<span>{{ $webinar->speaker_title }}</span>@endif</span>
        </div>
    @endif
</article>

<aside>
    <div class="cm-card cm-reg">
        <div class="cm-reg-when">
            {!! icon('calendar') !!}
            <span><strong>{{ local_date($webinar->starts_at, 'l, d F Y') }}</strong><small>{{ local_date($webinar->starts_at, 'h:i A') }} {{ __('to') }} {{ local_date($webinar->endsAt(), 'h:i A') }} ({{ __('Dhaka time') }})</small></span>
        </div>
        @if ($count >= 10)<p class="cm-muted small">{{ __(':n people registered', ['n' => num($count)]) }}</p>@endif

        @if ($webinar->isPast())
            <p class="cm-muted">{{ $embed ? __('This session is over. Watch the recording on this page.') : __('This session is over. The recording will be added here soon.') }}</p>
        @elseif ($registration)
            <div class="cm-reg-ok">{!! icon('check-circle') !!} <span>{{ __('You are registered as :name.', ['name' => $registration->name]) }}</span></div>
            @if ($webinar->joinOpen())
                <a href="{{ $webinar->platform_url }}" target="_blank" rel="noopener" class="btn btn-primary btn-block">{!! icon('video') !!} {{ __('Join now') }}</a>
            @else
                <p class="cm-muted small">{{ __('The join link appears here 30 minutes before the start. We will also send you a reminder.') }}</p>
            @endif
        @elseif ($webinar->canRegister())
            <form method="POST" action="{{ route('webinars.register', $webinar->slug) }}">
                @csrf
                @include('site.partials.errors')
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="cm-hp" aria-hidden="true">
                @if ($me)
                    <p class="cm-muted small">{{ __('Registering as :name.', ['name' => $me->name]) }}</p>
                    @unless ($me->phone)
                        <div class="field"><label for="wr-phone">{{ __('Mobile') }} <span class="req">*</span></label><input class="input" id="wr-phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX"></div>
                    @endunless
                    <button class="btn btn-primary btn-block">{!! icon('check') !!} {{ __('Register in one click') }}</button>
                @else
                    <div class="field"><label for="wr-name">{{ __('Name') }} <span class="req">*</span></label><input class="input" id="wr-name" name="name" value="{{ old('name') }}" required maxlength="120"></div>
                    <div class="field"><label for="wr-phone">{{ __('Mobile') }} <span class="req">*</span></label><input class="input" id="wr-phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX"></div>
                    <button class="btn btn-primary btn-block">{!! icon('check') !!} {{ __('Register free') }}</button>
                    <p class="cm-muted small mt-2">{{ __('Have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a> {{ __('to register in one click.') }}</p>
                @endif
            </form>
        @else
            <p class="cm-muted">{{ __('Registration for this webinar is closed.') }}</p>
        @endif
    </div>

    @if ($more->isNotEmpty())
        <div class="cm-card">
            <h2 class="cm-h3">{{ __('Other upcoming sessions') }}</h2>
            <ul class="cm-related">
                @foreach ($more as $m)<li><a href="{{ $m->url() }}"><span class="cm-related-n">{{ local_date($m->starts_at, 'd') }}</span><span>{{ $m->title }}<small>{{ local_date($m->starts_at, 'M, h:i A') }}</small></span></a></li>@endforeach
            </ul>
        </div>
    @endif
    <a href="{{ route('webinars.index') }}" class="btn btn-outline btn-block">{{ __('All webinars') }}</a>
</aside>
</div></section>
@endsection
