@extends('layouts.student')
@section('title', __('Institution-wise question bank'))
@section('description', __('Nursing exam questions grouped by the commission, directorate, university or council that set them.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'institutions'])
<div class="qx-head"><div><h1>{{ __('All institution-wise question banks') }}</h1><p>{{ __('Questions and practice arranged by institution') }}</p></div></div>
@if ($institutions->isNotEmpty())
    <div class="qx-grid qx-wide">
        @foreach ($institutions as $i)
            <a href="{{ route('qb.institution', $i->slug) }}" class="qx-ocard">
                <span class="qx-ohead"><span class="qx-logo">@if ($i->logo)<img src="{{ media($i->logo) }}" alt="" width="36" height="36" loading="lazy">@else{{ mb_substr($i->short_name ?: $i->name, 0, 3) }}@endif</span><strong>{{ $i->label() }}</strong></span>
                <span class="qx-stats">
                    <span>{{ __('Exams') }}: <b>{{ num($i->papers_count) }}</b></span>
                    @if ($i->mcq_count)<span>MCQ: <b>{{ num($i->mcq_count) }}</b></span>@endif
                    @if ($i->cq_count)<span>{{ __('CQ') }}: <b>{{ num($i->cq_count) }}</b></span>@endif
                    <span class="qx-go">{!! icon('play-circle') !!} {{ __('Practice') }}</span>
                </span>
            </a>
        @endforeach
    </div>
@else
    <div class="qx-empty">{!! icon('building') !!}<p>{{ __('No institutions yet') }}</p></div>
@endif
@endsection
