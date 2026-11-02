@extends('layouts.student')
@section('title', __('Classes'))

@section('dash')
<div class="ld-head"><div><small>{{ local_date(now(), 'l, d M Y') }}</small><h1>{{ __('Classes') }}</h1></div></div>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Today and upcoming') }}</h2></div>
    @forelse ($upcoming as $l)
        <div class="lc-row">
            <span class="lc-row-n"><b>{!! icon('live') !!}</b></span>
            <div class="lc-row-t">
                <strong>{{ $l->title }}</strong>
                <small>{{ $l->module->course->label() }} · {{ $l->live_at ? local_date($l->live_at, 'l, d M, h:i A') : __('Time to be announced') }}</small>
            </div>
            @if ($l->live_url && (! $l->live_at || $l->live_at->copy()->subMinutes(30)->isPast()))
                <a href="{{ route('student.lessons.show', $l) }}" class="tbtn tbtn-sm tbtn-red">{{ __('Join class') }}</a>
            @else
                <span class="lc-chip">{{ __('Link opens 30 min before') }}</span>
            @endif
        </div>
    @empty
        <p class="lc-empty">{{ __('No live classes scheduled right now.') }}</p>
    @endforelse
</section>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Recordings') }}</h2></div>
    @forelse ($recordings as $l)
        <a href="{{ route('student.lessons.show', $l) }}" class="lc-row ld-res">
            <span class="lc-l-ic">{!! icon('play-circle') !!}</span>
            <div class="lc-row-t"><strong>{{ $l->title }}</strong><small>{{ $l->module->course->label() }}</small></div>
            {!! icon('chevron-right', 'icon lc-l-go') !!}
        </a>
    @empty
        <p class="lc-empty">{{ __('Recordings of your classes will appear here.') }}</p>
    @endforelse
</section>
@endsection
