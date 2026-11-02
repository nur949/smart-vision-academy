@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Community'))
@section('description', __(setting('community_intro', 'Ask doubts, find a study partner from your batch, join the weekly webinar and see where our students work now.')))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => null], 'title' => setting('community_title', 'Study together, *ask freely*'), 'text' => setting('community_intro', 'Ask doubts, find a study partner from your batch, join the weekly webinar and see where our students work now.')])
<section class="page-body"><div class="container">
<div class="cm-hub">
    <div class="cm-hub-main">
        <a href="{{ route('forum.index') }}" class="cm-hub-lead">
            <span class="cm-hub-ic">{!! icon('help') !!}</span>
            <span class="cm-hub-lead-t">
                <strong>{{ __('Doubt forum') }}</strong>
                <span>{{ __('Stuck on a question from pharmacology, midwifery or the licensing syllabus? Ask it here. Students and teachers answer, and the best answer rises to the top.') }}</span>
                @if ($stats['questions'])<small>{{ __(':q questions, :a answered', ['q' => num($stats['questions']), 'a' => num($stats['answered'])]) }}</small>@endif
            </span>
            {!! icon('arrow-right', 'cm-go') !!}
        </a>

        @if ($recent->isNotEmpty())
            <ul class="cm-recent" aria-label="{{ __('Recent questions') }}">
                @foreach ($recent as $q)
                    <li>
                        <a href="{{ $q->url() }}">
                            <span class="cm-recent-n {{ $q->accepted_answer_id ? 'is-solved' : '' }}">{{ num($q->answers_count) }}<small>{{ __('answers') }}</small></span>
                            <span class="cm-recent-t">{{ $q->title }}@if ($q->subject)<small>{{ $q->subject->label() }}</small>@endif</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
        <div class="cm-hub-actions">
            <a href="{{ route('forum.create') }}" class="btn btn-primary">{!! icon('edit') !!} {{ __('Ask a question') }}</a>
            <a href="{{ route('forum.index', ['sort' => 'unanswered']) }}" class="btn btn-outline">{{ __('Answer someone') }}</a>
        </div>

        <div class="cm-hub-rows">
            <a href="{{ route('student.buddy') }}" class="cm-hub-row">
                <span class="cm-hub-ic">{!! icon('users') !!}</span>
                <span><strong>{{ __('Study buddy') }}</strong><span>{{ __('Find a partner from your own batch who studies the same subjects at the same time. Phone numbers are shared only when both of you agree.') }}</span></span>
                {!! icon('chevron-right', 'cm-go') !!}
            </a>
            <a href="{{ route('alumni.index') }}" class="cm-hub-row">
                <span class="cm-hub-ic">{!! icon('globe') !!}</span>
                <span><strong>{{ __('Where our students are now') }}</strong><span>{{ $stats['alumni'] ? __(':n former students in :c countries', ['n' => num($stats['alumni']), 'c' => num($stats['countries'])]) : __('Former students working in hospitals at home and abroad.') }}</span></span>
                {!! icon('chevron-right', 'cm-go') !!}
            </a>
            <a href="{{ route('webinars.index') }}" class="cm-hub-row">
                <span class="cm-hub-ic">{!! icon('video') !!}</span>
                <span><strong>{{ __('Weekly webinar') }}</strong><span>{{ __('One free live session every week on exams, jobs and licensing. Past sessions stay up as recordings.') }}</span></span>
                {!! icon('chevron-right', 'cm-go') !!}
            </a>
        </div>
    </div>

    <aside class="cm-hub-side">
        @if ($nextWebinar)
            <a href="{{ $nextWebinar->url() }}" class="cm-next">
                <span class="cm-next-date"><b>{{ local_date($nextWebinar->starts_at, 'd') }}</b><small>{{ local_date($nextWebinar->starts_at, 'M') }}</small></span>
                <span class="cm-next-t">
                    <small>{{ $nextWebinar->isLive() ? __('Live now') : __('Next webinar') }}</small>
                    <strong>{{ $nextWebinar->title }}</strong>
                    <span>{{ local_date($nextWebinar->starts_at, 'l, h:i A') }}@if ($nextWebinar->speaker_name) · {{ $nextWebinar->speaker_name }}@endif</span>
                </span>
            </a>
        @endif

        <div class="cm-card">
            <h2 class="cm-h3">{!! icon('message') !!} {{ __('Join your batch group') }}</h2>
            @auth
                @forelse ($groups as $g)
                    <div class="cm-group">
                        <strong>{{ $g['title'] }}</strong>
                        @if ($g['batch'])<small>{{ $g['batch'] }}</small>@endif
                        <div class="cm-group-links">
                            @foreach ($g['links'] as $l)<a href="{{ $l['url'] }}" target="_blank" rel="noopener nofollow" class="cm-chip">{!! icon($l['icon']) !!} {{ __($l['label']) }}</a>@endforeach
                        </div>
                    </div>
                @empty
                    <p class="cm-muted">{{ __('Group links appear here once your admission is approved and your batch has a group.') }}</p>
                @endforelse
            @else
                <p class="cm-muted">{{ __('Approved students see their WhatsApp, Telegram and Facebook batch groups here.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm">{!! icon('log-in') !!} {{ __('Log in') }}</a>
            @endauth
        </div>
    </aside>
</div>
</div></section>
@endsection
