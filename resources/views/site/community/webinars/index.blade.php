@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Weekly webinar'))
@section('description', __('Free weekly live sessions on nursing exams, licensing and jobs at home and abroad. Register in one click.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@php $lead = $upcoming->first(); @endphp
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Webinars' => null], 'title' => 'Weekly *webinar*', 'text' => 'One free live session every week. Register, get a reminder, join from your phone.'])
<section class="page-body"><div class="container">

@if ($lead)
    <a href="{{ $lead->url() }}" class="cm-wb-lead">
        <div class="cm-wb-when">
            <small>{{ $lead->isLive() ? __('Live now') : __('Next session') }}</small>
            <b>{{ local_date($lead->starts_at, 'd') }}</b>
            <span>{{ local_date($lead->starts_at, 'F') }}</span>
            <span>{{ local_date($lead->starts_at, 'l, h:i A') }}</span>
        </div>
        <div class="cm-wb-lead-t">
            <h2>{{ $lead->title }}</h2>
            @if ($lead->excerpt)<p>{{ $lead->excerpt }}</p>@endif
            @if ($lead->speaker_name)
                <div class="cm-speaker">
                    <span class="cm-av">@if ($lead->speaker_photo)<img src="{{ media($lead->speaker_photo) }}" alt="" loading="lazy">@else{{ initials($lead->speaker_name) }}@endif</span>
                    <span><strong>{{ $lead->speaker_name }}</strong>@if ($lead->speaker_title)<small>{{ $lead->speaker_title }}</small>@endif</span>
                </div>
            @endif
            <span class="btn btn-primary">{{ $lead->canRegister() ? __('Register free') : __('View details') }} {!! icon('arrow-right') !!}</span>
        </div>
    </a>
@endif

@if ($upcoming->count() > 1)
    <h2 class="cm-sec-h">{{ __('Coming up') }}</h2>
    <ul class="cm-wb-list">
        @foreach ($upcoming->skip(1) as $w)
            <li>
                <a href="{{ $w->url() }}">
                    <span class="cm-wb-date"><b>{{ local_date($w->starts_at, 'd') }}</b><small>{{ local_date($w->starts_at, 'M') }}</small></span>
                    <span class="cm-wb-t"><strong>{{ $w->title }}</strong><small>{{ local_date($w->starts_at, 'l, h:i A') }}@if ($w->speaker_name) · {{ $w->speaker_name }}@endif</small></span>
                    {!! icon('chevron-right', 'cm-go') !!}
                </a>
            </li>
        @endforeach
    </ul>
@endif

@if (! $lead)
    <div class="empty">{!! icon('calendar') !!}<h3>{{ __('The next webinar will be announced soon') }}</h3><p>{{ __('Follow our Facebook page or check back on Saturday.') }}</p></div>
@endif

@if ($past->isNotEmpty())
    <h2 class="cm-sec-h">{{ __('Past sessions') }}</h2>
    <div class="cm-wb-past">
        @foreach ($past as $w)
            <a href="{{ $w->url() }}" class="cm-wb-card">
                <span class="cm-wb-thumb">
                    @if ($thumb = youtube_thumb($w->recording_url))<img src="{{ $thumb }}" alt="" loading="lazy" width="480" height="270">@else{!! icon('video') !!}@endif
                    @if ($w->recording_url)<em>{!! icon('play') !!} {{ __('Recording') }}</em>@endif
                </span>
                <span class="cm-wb-card-t">
                    <small>{{ local_date($w->starts_at, 'd M Y') }}</small>
                    <strong>{{ $w->title }}</strong>
                    @if ($w->speaker_name)<span>{{ $w->speaker_name }}</span>@endif
                </span>
            </a>
        @endforeach
    </div>
    {{ $past->links() }}
@endif
</div></section>
@endsection
