@extends('layouts.student')
@section('title', __(':name question analysis', ['name' => $institution->label()]))
@section('description', __('Which subjects and topics :name recruitment exam questions came from, with counts and share per subject and year.', ['name' => $institution->label()]))
@section('robots', 'index, follow')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-jobprep.css') }}?v={{ filemtime(public_path('assets/site/mod-jobprep.css')) }}">
@endpush

@section('dash')
@include('site.qb.partials.assets')
@php
    $all = $totals['mcq'] + $totals['written'];
    $top = collect($subjects)->first(fn ($r) => $r['subject']);
@endphp
<div class="jp">
    <header class="jp-top jp-top-a">
        <div class="jp-intro">
            <nav class="jp-crumbs"><a href="{{ route('jobprep.index') }}">{{ __('Job Assistant') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Analysis') }}</span></nav>
            <div class="jp-who">
                <span class="qx-logo">@if ($institution->logo)<img src="{{ media($institution->logo) }}" alt="" width="36" height="36" loading="lazy">@else{{ mb_substr($institution->short_name ?: $institution->name, 0, 3) }}@endif</span>
                <h1>{{ $institution->label() }}</h1>
            </div>
            <p>
                {{ __('Where the questions in this institution\'s recruitment exams came from.') }}
                @if ($top){{ __(':subject is asked most, :n% of all questions.', ['subject' => $top['subject']->label(), 'n' => num($top['share'])]) }}@endif
            </p>
        </div>
        <dl class="jp-figs jp-figs-4 jp-sum">
            <div><dt>{{ __('Exams') }}</dt><dd>{{ num($totals['papers']) }}</dd></div>
            <div><dt>MCQ</dt><dd>{{ num($totals['mcq']) }}</dd></div>
            <div><dt>{{ __('Written') }}</dt><dd>{{ num($totals['written']) }}</dd></div>
            <div><dt>{{ __('Subjects') }}</dt><dd>{{ num($totals['subjects']) }}</dd></div>
        </dl>
    </header>

    <section class="jp-sec" aria-labelledby="jp-share">
        <div class="jp-sec-h">
            <div><h2 id="jp-share">{{ __('Questions by subject') }}</h2><p>{{ __('A question repeated in several exams is counted once') }}</p></div>
            <a href="{{ route('qb.institution', $institution->slug) }}" class="jp-more">{!! icon('play-circle') !!} {{ __('Practice this institution') }}</a>
        </div>
        @if ($all)
            <div class="jp-share">
                @foreach ($subjects as $r)
                    <details class="jp-share-r">
                        <summary>
                            <span class="jp-share-n">{{ $r['subject'] ? $r['subject']->label() : __('Not classified') }}</span>
                            <span class="jp-share-c">
                                <span>MCQ <b>{{ num($r['mcq']) }}</b></span>
                                @if ($r['written'])<span>{{ __('Written') }} <b>{{ num($r['written']) }}</b></span>@endif
                            </span>
                            <span class="jp-share-b"><span class="jp-meter"><span style="width: {{ $r['share'] }}%"></span></span><b>{{ num($r['share']) }}%</b></span>
                            {!! icon('chevron-down', 'icon jp-chev') !!}
                        </summary>
                        <div class="jp-topics">
                            <ul>
                                @foreach ($r['topics'] as $topic => $n)
                                    <li><span>{{ $topic !== '' ? $topic : __('General') }}</span><b>{{ num($n) }}</b></li>
                                @endforeach
                            </ul>
                            @if ($r['subject'])
                                <div class="jp-links">
                                    @if ($r['mcq'])<a href="{{ route('qb.fast.run', ['subject' => $r['subject']->id]) }}">{!! icon('play-circle') !!} {{ __('Practice') }}</a>@endif
                                    <a href="{{ route('qb.subject', $r['subject']->id) }}">{!! icon('book-open') !!} {{ __('Read questions') }}</a>
                                    @if ($canBuild)<a href="{{ route('student.eqb.index', ['subject' => $r['subject']->id, 'institution' => $institution->id]) }}">{!! icon('pen') !!} {{ __('Create question') }}</a>@endif
                                </div>
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
        @else
            <div class="qx-empty">{!! icon('bar-chart') !!}<p>{{ __('No questions added to these papers yet') }}</p></div>
        @endif
    </section>

    @if ($all && count($years) > 1)
        <section class="jp-sec" aria-labelledby="jp-years">
            <div class="jp-sec-h"><div><h2 id="jp-years">{{ __('Subjects year by year') }}</h2><p>{{ __('Questions from each subject in every exam year') }}</p></div></div>
            <div class="jp-scroll">
                <table class="jp-table">
                    <thead><tr><th scope="col">{{ __('Subject') }}</th>@foreach ($years as $y)<th scope="col" class="num">{{ num($y) }}</th>@endforeach<th scope="col" class="num">{{ __('Total') }}</th></tr></thead>
                    <tbody>
                        @foreach ($subjects as $r)
                            <tr>
                                <th scope="row">{{ $r['subject'] ? $r['subject']->label() : __('Not classified') }}</th>
                                @foreach ($years as $y)<td class="num {{ ($r['years'][$y] ?? 0) ? '' : 'nil' }}">{{ ($r['years'][$y] ?? 0) ? num($r['years'][$y]) : '-' }}</td>@endforeach
                                <td class="num"><b>{{ num($r['total']) }}</b></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="jp-sec" aria-labelledby="jp-papers">
        <div class="jp-sec-h"><div><h2 id="jp-papers">{{ __('Recruitment exams') }}</h2><p>{{ __('Every recruitment paper from this institution in the question bank') }}</p></div></div>
        <div class="jp-rows">
            @foreach ($papers as $paper)@include('site.jobprep.partials.paper-row', ['progress' => $paperProgress])@endforeach
        </div>
    </section>
</div>
@endsection
