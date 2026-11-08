@extends('layouts.student')
@section('title', __('Job Assistant'))
@section('description', __('Past nurse and midwife recruitment exam questions by institution and subject, with practice and progress in one place.'))
@section('robots', 'index, follow')
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-jobprep.css') }}?v={{ filemtime(public_path('assets/site/mod-jobprep.css')) }}">
@endpush

@section('dash')
@include('site.qb.partials.assets')
@include('site.qb.partials.pro-strip')
<div class="jp">
    <header class="jp-top">
        <div class="jp-intro">
            <nav class="jp-crumbs"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Job Assistant') }}</span></nav>
            <h1>{{ __('Prepare for nurse and midwife recruitment exams') }}</h1>
            <p>{{ __('Past recruitment papers sorted by institution and subject. Practise them, see what each institution asks most, and keep track of what you have covered.') }}</p>
            <small>{{ __('From :p recruitment papers of :i institutions', ['p' => num($totals['papers']), 'i' => num($totals['institutions'])]) }}</small>
        </div>
        <div class="jp-bank">
            <div class="jp-bank-c">
                <small>{{ __('MCQ questions') }}</small>
                <strong>{{ num($totals['mcq']) }}</strong>
                <a href="{{ route('qb.fast') }}" class="jp-btn qx-btn-soft">{!! icon('play-circle') !!} {{ __('Practice MCQ') }}</a>
            </div>
            <div class="jp-bank-c">
                <small>{{ __('Written questions') }}</small>
                <strong>{{ num($totals['written']) }}</strong>
                <a href="{{ route('qb.papers', ['group' => 'jobs', 'type' => 'written']) }}" class="jp-btn qx-btn-plain">{!! icon('book-open') !!} {{ __('Practice written') }}</a>
            </div>
        </div>
    </header>

    <section class="jp-sec" aria-labelledby="jp-latest">
        <div class="jp-sec-h">
            <div><h2 id="jp-latest">{{ __('Latest question banks') }}</h2><p>{{ __('The most recent recruitment exams, newest first') }}</p></div>
            @guest<a href="{{ route('login') }}" class="jp-more">{!! icon('log-in') !!} {{ __('Log in to track your progress') }}</a>@endguest
            <a href="{{ route('qb.papers', ['group' => 'jobs']) }}" class="jp-more">{{ __('All job papers') }} {!! icon('arrow-right') !!}</a>
        </div>
        @if ($latest->isNotEmpty())
            <div class="jp-rows">
                @foreach ($latest as $paper)@include('site.jobprep.partials.paper-row', ['progress' => $paperProgress])@endforeach
            </div>
        @else
            <div class="qx-empty">{!! icon('file-text') !!}<p>{{ __('No recruitment papers yet') }}</p></div>
        @endif
    </section>

    <section class="jp-sec" aria-labelledby="jp-inst">
        <div class="jp-sec-h">
            <div><h2 id="jp-inst">{{ __('By institution') }}</h2><p>{{ __('Who set the exam, and which subjects their questions came from') }}</p></div>
        </div>
        @if ($institutions->isNotEmpty())
            <div class="jp-inst">
                @foreach ($institutions as $i)
                    <article class="jp-inst-c">
                        <a href="{{ route('qb.institution', $i->slug) }}" class="qx-ohead"><span class="qx-logo">@if ($i->logo)<img src="{{ media($i->logo) }}" alt="" width="36" height="36" loading="lazy">@else{{ mb_substr($i->short_name ?: $i->name, 0, 3) }}@endif</span><strong>{{ $i->label() }}</strong></a>
                        <dl class="jp-figs">
                            <div><dt>{{ __('Exams') }}</dt><dd>{{ num($i->papers) }}</dd></div>
                            <div><dt>MCQ</dt><dd>{{ num($i->mcq) }}</dd></div>
                            <div><dt>{{ __('Written') }}</dt><dd>{{ num($i->written) }}</dd></div>
                        </dl>
                        <div class="jp-links">
                            <a href="{{ route('jobprep.analysis', $i->slug) }}">{!! icon('bar-chart') !!} {{ __('Analysis') }}</a>
                            <a href="{{ route('qb.institution', $i->slug) }}">{!! icon('play-circle') !!} {{ __('Practice') }}</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="qx-empty">{!! icon('building') !!}<p>{{ __('No institutions yet') }}</p></div>
        @endif
    </section>

    <section class="jp-sec" aria-labelledby="jp-subj">
        <div class="jp-sec-h">
            <div><h2 id="jp-subj">{{ __('By subject') }}</h2><p>{{ __('Questions from recruitment exams, grouped by subject, most asked first') }}</p></div>
        </div>
        @if ($subjects->isNotEmpty())
            <div class="jp-subj">
                @foreach ($subjects as $s)
                    @php $pct = $subjectProgress[$s->id] ?? 0; @endphp
                    <article class="jp-subj-c">
                        <a href="{{ route('qb.subject', $s->id) }}" class="jp-subj-t">{{ $s->label() }}</a>
                        <dl class="jp-figs jp-figs-4">
                            <div><dt>MCQ</dt><dd>{{ num($s->mcq) }}</dd></div>
                            <div><dt>{{ __('Written') }}</dt><dd>{{ num($s->written) }}</dd></div>
                            <div><dt>{{ __('Exams') }}</dt><dd>{{ num($s->papers) }}</dd></div>
                            <div><dt>{{ __('Books') }}</dt><dd>{{ num($s->books) }}</dd></div>
                        </dl>
                        @auth
                            <div class="jp-prog"><span class="jp-meter"><span style="width: {{ $pct }}%"></span></span><small>{{ __(':n% covered', ['n' => num($pct)]) }}</small></div>
                        @endauth
                        <div class="jp-links">
                            @if ($s->mcq)
                                <a href="{{ route('qb.fast.run', ['subject' => $s->id]) }}">{!! icon('play-circle') !!} {{ __('Practice') }}</a>
                            @else
                                <a href="{{ route('qb.subject', ['id' => $s->id, 'type' => 'written']) }}">{!! icon('book-open') !!} {{ __('Read questions') }}</a>
                            @endif
                            @if ($canBuild)
                                <a href="{{ route('student.eqb.index', ['subject' => $s->id]) }}">{!! icon('pen') !!} {{ __('Create question') }}</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="qx-empty">{!! icon('book-open') !!}<p>{{ __('No subjects yet') }}</p></div>
        @endif
    </section>
</div>
@endsection
