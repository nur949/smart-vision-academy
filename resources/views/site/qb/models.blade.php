@extends('layouts.student')
@section('title', __('Model tests'))
@section('description', __('Prepared nursing model tests and admission tests with time, marks and instant results.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'models'])
<div class="qx-head"><div><h1>{{ __('Model tests and admission tests') }}</h1><p>{{ __('Questions and solutions with every model test') }}</p></div><span class="qx-count">{{ __(':n tests', ['n' => num($tests->total())]) }}</span></div>
@if ($tests->isEmpty())
    <div class="qx-empty">{!! icon('timer') !!}<p>{{ __('No model tests yet') }}</p></div>
@else
    <div class="qx-grid qx-wide">
        @foreach ($tests as $t)
            @php $state = $t->statusLabel(); @endphp
            <article class="qx-test">
                <div class="qx-test-top"><a href="{{ route('exams.show', $t->slug) }}">{{ $t->title }}</a><span class="qx-tag {{ $t->access === 'public' ? '' : 'paid' }}">{{ $t->access === 'public' ? __('FREE') : __('LOGIN') }}</span></div>
                <div class="qx-test-m">
                    <span>{!! icon('help') !!} <b>{{ num($t->questions_count) }}</b> {{ __('Ques') }}</span>
                    <span>{!! icon('clock') !!} <b>{{ num($t->duration_minutes) }}</b> {{ __('Mins') }}</span>
                    @if ($t->marks_total > 0)<span>{!! icon('target') !!} <b>{{ num((float) $t->marks_total + 0) }}</b> {{ __('Marks') }}</span>@endif
                    <span>{!! icon('users') !!} <b>{{ num($t->attempts_count) }}</b> {{ __('Part.') }}</span>
                </div>
                <div class="qx-test-f">
                    <span class="qx-status {{ $state === 'Upcoming' ? 'upcoming' : ($state === 'Ended' ? 'ended' : '') }}">{{ $state === 'Live' ? __('Ongoing') : __($state) }}</span>
                    <a href="{{ route('exams.show', $t->slug) }}">{{ $state === 'Ended' ? __('View') : __('Start Exam') }} {!! icon('play') !!}</a>
                </div>
            </article>
        @endforeach
    </div>
    <div class="qx-pager">{{ $tests->links() }}</div>
@endif
@endsection
