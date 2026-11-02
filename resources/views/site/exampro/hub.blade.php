@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Exam System'))
@section('description', __('Free weekly model tests, 10 MCQ every day, free subject sets and paid test packs for nursing licensing and job exams.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => null], 'title' => 'Exam System', 'text' => 'Practise free every day. Unlock full mock exams with detailed analytics when you are ready.'])
<section class="page-body"><div class="container">

@if ($mine)
    <div class="ep-mine">
        <div>
            <h2>{{ __('My access') }}</h2>
            <p class="muted">
                @if ($mine['subscription'])
                    {{ __('Subscription active until :date.', ['date' => local_date($mine['subscription']->ends_at, 'd M Y')]) }}
                @elseif ($mine['packs']->isNotEmpty())
                    {{ __(':n test packs active.', ['n' => num($mine['packs']->count())]) }}
                @else
                    {{ __('Free tier. Paid tests need a pack or the subscription.') }}
                @endif
                @if ($mine['today']) {{ __('Today\'s MCQ: :s of :t.', ['s' => num($mine['today']->score), 't' => num($mine['today']->total)]) }}@endif
            </p>
        </div>
        <a href="{{ route('student.exampro.packs') }}" class="btn btn-outline btn-sm">{{ __('My test packs') }} {!! icon('arrow-right') !!}</a>
    </div>
@endif

<div class="ep-section-head"><h2>{{ __('Free tier') }}</h2><p class="muted">{{ __('No payment needed. Log in so your scores and merit positions are saved.') }}</p></div>
<div class="ep-free">
    <a href="{{ route('exampro.free') }}" class="ep-tile ep-tile-wide">
        <span class="ep-tile-ic">{!! icon('calendar') !!}</span>
        <span class="ep-tile-body">
            <strong>{{ __('Weekly free model test') }}</strong>
            @if ($weekly)
                <span>{{ $weekly->title }}</span>
                <small>{{ $weekly->starts_at && $weekly->starts_at->isFuture() ? __('Starts :d', ['d' => local_date($weekly->starts_at, 'l, d M, h:i A')]) : __('Running now') }}</small>
            @else
                <span>{{ __('Every :day night with a full merit list.', ['day' => local_date($nextSlot, 'l')]) }}</span>
                <small>{{ __('Next slot: :d', ['d' => local_date($nextSlot, 'l, d M, h:i A')]) }}</small>
            @endif
        </span>
        {!! icon('chevron-right', 'icon ep-go') !!}
    </a>
    <a href="{{ route('exampro.daily') }}" class="ep-tile">
        <span class="ep-tile-ic">{!! icon('zap') !!}</span>
        <span class="ep-tile-body"><strong>{{ __('Daily :n MCQ', ['n' => num($dailySize)]) }}</strong><span>{{ __('A fresh mixed set every morning. Answers checked instantly.') }}</span></span>
        {!! icon('chevron-right', 'icon ep-go') !!}
    </a>
    <a href="{{ route('qb.papers') }}" class="ep-tile">
        <span class="ep-tile-ic">{!! icon('history') !!}</span>
        <span class="ep-tile-body"><strong>{{ __('Previous year questions') }}</strong><span>{{ __(':n papers with answers, sorted by exam and year.', ['n' => num($paperCount)]) }}</span></span>
        {!! icon('chevron-right', 'icon ep-go') !!}
    </a>
    <a href="{{ route('exampro.scholarship') }}" class="ep-tile">
        <span class="ep-tile-ic">{!! icon('award') !!}</span>
        <span class="ep-tile-body"><strong>{{ __('Scholarship test') }}</strong><span>{{ $scholarship ? $scholarship->title : __('Score well before admission and save on the course fee.') }}</span></span>
        {!! icon('chevron-right', 'icon ep-go') !!}
    </a>
</div>

@if ($subjectSets->isNotEmpty())
    <h3 class="ep-sub">{{ __('Free subject-wise sets') }}</h3>
    <div class="ep-subjects">
        @foreach ($subjectSets as $row)
            <div class="ep-subject">
                <strong>{{ $row['subject'] ?? __('General') }}</strong>
                <ul>
                    @foreach ($row['free'] as $x)
                        <li><a href="{{ route('exams.show', $x['slug']) }}">{{ $x['title'] }}</a><small>{{ __(':n questions', ['n' => num($x['questions'])]) }}</small></li>
                    @endforeach
                    @if (! $row['free'])<li class="muted">{{ __('No free set yet.') }}</li>@endif
                </ul>
                @if ($row['paid'])<small class="ep-more">{!! icon('lock') !!} {{ __(':n more sets in the paid tier', ['n' => num($row['paid'])]) }}</small>@endif
            </div>
        @endforeach
    </div>
@endif

<div class="ep-section-head" id="paid"><h2>{{ __('Paid tier') }}</h2><p class="muted">{{ __('Full mock exams in the real format with negative marking, then a detailed report: accuracy, time per question, weak topics and your percentile.') }}</p></div>
<div class="ep-paid">
    <div class="ep-sub-card">
        <span class="ep-label">{{ __('Monthly subscription') }}</span>
        <div class="ep-price"><b>{{ money($subPrice) }}</b><span>/ {{ __(':n days', ['n' => num($subDays)]) }}</span></div>
        <p>{{ __('Every paid test on the site while it is active. Renew any time; new days add to the end.') }}</p>
        <a href="{{ route('exampro.subscribe') }}" class="btn btn-primary btn-block">{{ __('Subscribe') }}</a>
    </div>
    <div class="ep-packs">
        @forelse ($packs as $p)
            <a href="{{ route('exampro.pack', $p->slug) }}" class="ep-pack">
                @if ($p->cover)<img src="{{ media($p->cover) }}" alt="" loading="lazy" width="96" height="96">@else<span class="ep-pack-ic">{!! icon('layers') !!}</span>@endif
                <span class="ep-pack-body">
                    <strong>{{ $p->displayTitle() }}</strong>
                    <small>{{ __(':n tests added', ['n' => num($p->exams_count)]) }} · {{ __(':n days access', ['n' => num($p->validity_days)]) }}</small>
                </span>
                <span class="ep-pack-price">@if ($p->hasDiscount())<s>{{ money($p->price) }}</s>@endif<b>{{ money($p->price()) }}</b></span>
            </a>
        @empty
            <div class="empty">{!! icon('layers') !!}<h3>{{ __('Test packs are coming soon') }}</h3></div>
        @endforelse
    </div>
</div>

</div></section>
@endsection
