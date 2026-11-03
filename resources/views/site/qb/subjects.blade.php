@extends('layouts.student')
@section('title', __('Subject-wise question bank'))
@section('description', __('Questions grouped by subject and topic, with every exam a repeated question appeared in.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'subjects'])
<div class="qx-head"><div><h1>{{ __('All subject-wise question banks') }}</h1><p>{{ __('Questions and practice arranged by subject') }}</p></div></div>
@forelse ($grouped as $group)
    <h2 class="qx-section">{{ $group['title'] }}</h2>
    <div class="qx-grid qx-wide">
        @foreach ($group['items'] as $r)
            <div class="qx-ocard">
                <a href="{{ route('qb.subject', $r['subject']->id) }}" class="qx-ohead"><strong>{{ $r['subject']->label() }}</strong></a>
                <span class="qx-stats">
                    <span>MCQ <b>{{ num($r['mcq']) }}</b></span>
                    @if ($r['written'])<span>{{ __('CQ') }} <b>{{ num($r['written']) }}</b></span>@endif
                    @if ($r['mcq'])<a href="{{ route('qb.fast.run', ['subject' => $r['subject']->id]) }}" class="qx-go">{!! icon('play-circle') !!} {{ __('Practice') }}</a>@endif
                </span>
            </div>
        @endforeach
    </div>
@empty
    <div class="qx-empty">{!! icon('book-open') !!}<p>{{ __('No subjects yet') }}</p></div>
@endforelse
@endsection
