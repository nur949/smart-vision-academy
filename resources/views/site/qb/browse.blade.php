@extends('layouts.qb')
@section('title', $owner->label())
@section('description', __(':name: past exam papers with solutions, exams and practice.', ['name' => $owner->label()]))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => $kind === 'post' ? 'posts' : 'institutions'])
@php
    $type = (string) request('type');
    $latest = request('sort') === 'latest';
    $pill = fn (array $set) => route($kind === 'post' ? 'qb.post' : 'qb.institution', array_filter(['slug' => $owner->slug, 'progress' => request('progress'), 'year' => request('year')]) + $set);
@endphp
<div id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="qx-head">
        <a href="{{ $back }}" class="qx-back">{!! icon('arrow-left') !!} <h1>{{ $owner->label() }}</h1></a>
        <span class="qx-count">{{ __(':n papers', ['n' => num($papers->total())]) }}</span>
    </div>
    <div class="qx-bar">
        <nav class="qx-pills" aria-label="{{ __('Question type') }}">
            <a href="{{ $pill([]) }}" class="{{ $type === '' && ! $latest ? 'active' : '' }}">{{ __('All') }}</a>
            <a href="{{ $pill(['type' => 'mcq']) }}" class="{{ $type === 'mcq' ? 'active' : '' }}">MCQ</a>
            <a href="{{ $pill(['type' => 'written']) }}" class="{{ $type === 'written' ? 'active' : '' }}">{{ __('CQ') }}</a>
            <a href="{{ $pill(['type' => 'mixed']) }}" class="{{ $type === 'mixed' ? 'active' : '' }}">MCQ + {{ __('CQ') }}</a>
        </nav>
        <form method="GET" x-data="qxAutoSubmit" @change="submit">
            @if ($type)<input type="hidden" name="type" value="{{ $type }}">@endif
            @auth
                <select name="progress" class="qx-select" aria-label="{{ __('Progress') }}">
                    <option value="">{{ __('All progress') }}</option>
                    <option value="todo" @selected(request('progress') === 'todo')>{{ __('Not done yet') }}</option>
                    <option value="done" @selected(request('progress') === 'done')>{{ __('Done') }}</option>
                </select>
            @endauth
            @if ($years->isNotEmpty())
                <select name="year[]" class="qx-select" aria-label="{{ __('Year') }}">
                    <option value="">{{ __('All years') }}</option>
                    @foreach ($years as $y)<option value="{{ $y }}" @selected(in_array((string) $y, array_map('strval', (array) request('year', [])), true))>{{ num($y) }}</option>@endforeach
                </select>
            @endif
        </form>
    </div>
    @if ($postSummary && $postSummary['rows']->isNotEmpty())
        @include('site.qb.partials.post-summary', ['summary' => $postSummary, 'postName' => $owner->label(),
            'cellUrl' => fn ($inst, $year = null) => route('qb.papers', array_filter(['post' => $owner->slug, 'institution' => $inst, 'year' => $year]))])
    @endif
    @if ($papers->isEmpty())
        <div class="qx-empty">{!! icon('search') !!}<p>{{ __('No paper matches these filters.') }}</p></div>
    @else
        <div class="qx-grid qx-wide">@foreach ($papers as $paper)@include('site.qb.partials.exam-card')@endforeach</div>
        <div class="qx-pager">{{ $papers->links() }}</div>
    @endif
</div>
@endsection
