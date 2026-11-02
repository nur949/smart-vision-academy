@extends('layouts.student')
@section('title', __('My dashboard'))

@php
    $first = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;
    $a = $analytics;
    $spark = \App\Support\Analytics::sparkline($a['trend']);
@endphp

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ local_date(now(), 'l, d M Y') }}</small>
        <h1>{{ __('Hello, :name', ['name' => $first]) }}</h1>
    </div>
    <div class="ld-head-actions">
        @if (Route::has('practice.index'))<a href="{{ route('practice.index') }}" class="tbtn tbtn-purple">{!! icon('clipboard-check') !!} {{ __('Free MCQ practice') }}</a>@endif
        <a href="{{ route('courses.index') }}" class="tbtn tbtn-ghostdark">{!! icon('plus') !!} {{ __('Join a course') }}</a>
    </div>
</div>

@forelse ($todayLive as $l)
    <div class="lc-live">
        <span class="lc-live-ic">{!! icon('live') !!}</span>
        <div class="lc-live-t">
            <small>{{ __("Today's live class") }}</small>
            <strong>{{ $l->title }}</strong>
            <span>{{ local_date($l->live_at, 'h:i A') }}@if ($l->live_at->isPast()) · {{ __('Started') }}@endif</span>
        </div>
        <a href="{{ route('student.lessons.show', $l->id) }}" class="tbtn tbtn-red">{{ __('Join class') }}</a>
    </div>
@empty
    @if ($active->isNotEmpty())
        <div class="lc-live ld-nolive">
            <span class="lc-live-ic">{!! icon('live') !!}</span>
            <div class="lc-live-t"><small>{{ __("Today's live class") }}</small><strong>{{ __('No live class today') }}</strong>@if ($upcomingLive->isNotEmpty())<span>{{ __('Next: :t, :d', ['t' => $upcomingLive->first()->title, 'd' => local_date($upcomingLive->first()->live_at, 'd M, h:i A')]) }}</span>@endif</div>
        </div>
    @endif
@endforelse

@foreach ($enrollments->where('status', 'unpaid') as $e)
    <div class="alert alert-warn" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap">
        <div><strong>{{ $e->course->label() }}</strong> · <code>{{ $e->enrollment_no }}</code><br>{{ __('Your seat is saved. Pay :amount online to open your classes.', ['amount' => money($e->amount)]) }}</div>
        <a href="{{ route('payment.enrollment', $e) }}" class="tbtn tbtn-sm tbtn-green">{{ __('Pay online now') }}</a>
    </div>
@endforeach

@foreach ($enrollments->whereIn('status', ['pending', 'correction', 'rejected']) as $e)
    <div class="alert {{ $e->status === 'correction' ? 'alert-warn' : ($e->status === 'rejected' ? 'alert-error' : 'alert-info') }}" style="display:flex;justify-content:space-between;gap:1rem;align-items:center;flex-wrap:wrap">
        <div>
            <strong>{{ $e->course->label() }}</strong> · <code>{{ $e->enrollment_no }}</code><br>
            @if ($e->status === 'pending') {{ __('Payment submitted. We are verifying it and will open your classes soon.') }}
            @elseif ($e->status === 'correction') {{ __('Please correct your payment details. Note: :note', ['note' => $e->remarks]) }}
            @else {{ __('Not approved.') }} {{ $e->remarks }} @endif
        </div>
        @if ($e->isEditable())<a href="{{ route('student.enrollments.edit', $e) }}" class="tbtn tbtn-sm {{ $e->status === 'correction' ? 'tbtn-red' : 'tbtn-ghostdark' }}">{{ $e->status === 'correction' ? __('Fix payment details') : __('View application') }}</a>@endif
    </div>
@endforeach

<div class="lc-stats">
    <div><small>{{ __('Active courses') }}</small><strong>{{ num($stats['courses']) }}</strong></div>
    <div><small>{{ __('Tests taken') }}</small><strong>{{ num($stats['tests']) }}</strong></div>
    <div><small>{{ __('MCQ accuracy') }}</small><strong>{{ $a['accuracy'] !== null ? num($a['accuracy']).'%' : '-' }}</strong></div>
    <div><small>{{ __('Latest merit position') }}</small><strong>@if ($a['rank'])#{{ num($a['rank']['position']) }} <em>/ {{ num($a['rank']['of']) }}</em>@else-@endif</strong></div>
</div>

@includeIf('student.engage.partials.streak-card')

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Continue learning') }}</h2><a href="{{ route('student.courses') }}" class="ld-link">{{ __('All my courses') }} {!! icon('arrow-right') !!}</a></div>
    @forelse ($active as $e)
        @php $p = $e->progress(); @endphp
        <a href="{{ route('student.courses.show', $e) }}" class="ld-course">
            <span class="ld-course-media">@if ($e->course->thumbnail)<img src="{{ media($e->course->thumbnail) }}" alt="">@else{!! icon('graduation') !!}@endif</span>
            <span class="ld-course-body">
                <strong>{{ $e->course->label() }}</strong>
                <small>{{ __($e->modeLabel()) }} · {{ $e->batch?->name ?? __('All batches') }}@if ($e->branch) · {{ $e->branch->label() }}@endif</small>
                <span class="lc-bar ld-bar"><span style="width:{{ $p }}%"></span></span>
                <small>{{ __(':p% complete', ['p' => num($p)]) }}@if ($e->access_ends_at) · {{ __('Access until :d', ['d' => local_date($e->access_ends_at, 'd M Y')]) }}@endif</small>
            </span>
            <span class="tbtn tbtn-red tbtn-sm">{!! icon('play') !!} {{ __('Continue') }}</span>
        </a>
    @empty
        <div class="ll-soon">{!! icon('graduation') !!}<h3>{{ __('No active course yet') }}</h3><p>{{ __('Pick a course for your next exam and start learning.') }}</p><a href="{{ route('courses.index') }}" class="tbtn tbtn-red mt-2">{{ __('Browse courses') }}</a></div>
    @endforelse
</section>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Subject accuracy') }}</h2></div>
        @forelse ($a['subjects'] as $s)
            <div class="ld-acc">
                <div><span>{{ __($s['name']) }}</span><b class="{{ $s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '') }}">{{ num($s['pct']) }}%</b></div>
                <span class="ld-acc-bar"><span class="{{ $s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '') }}" style="width:{{ $s['pct'] }}%"></span></span>
                <small>{{ __(':c of :t correct', ['c' => num($s['correct']), 't' => num($s['total'])]) }}</small>
            </div>
        @empty
            <p class="lc-empty">{{ __('Answer a few MCQs to see your accuracy by subject.') }}</p>
        @endforelse
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Score trend') }}</h2><small class="muted">{{ __('Last :n exams', ['n' => num($a['trend']->count())]) }}</small></div>
        @if ($spark)
            <svg class="ld-spark" viewBox="0 0 300 80" preserveAspectRatio="none" role="img" aria-label="{{ __('Score trend') }}">
                <line x1="0" y1="40" x2="300" y2="40" class="mid"/>
                <polyline points="{{ $spark }}"/>
                @foreach (explode(' ', $spark) as $pt)@php [$x, $y] = explode(',', $pt); @endphp<circle cx="{{ $x }}" cy="{{ $y }}" r="3"/>@endforeach
            </svg>
            <div class="ld-spark-l"><span>{{ num((int) $a['trend']->first()->percentage) }}%</span><span>{{ num((int) $a['trend']->last()->percentage) }}%</span></div>
        @else
            <p class="lc-empty">{{ __('Your score trend appears after your first exam.') }}</p>
        @endif
        <h3 class="ld-h3">{{ __('Weak topics') }}</h3>
        @forelse ($a['weak'] as $w)
            <div class="ld-weak"><span>{{ __($w['name']) }}</span><b>{{ num($w['pct']) }}%</b></div>
        @empty
            <p class="lc-empty">{{ $a['answered'] ? __('No weak topics. Keep it up.') : __('We will list topics to revise here.') }}</p>
        @endforelse
        @if ($a['weak']->isNotEmpty() && Route::has('practice.index'))<a href="{{ route('practice.index') }}" class="tbtn tbtn-purple tbtn-sm mt-2">{{ __('Practice weak topics') }}</a>@endif
    </section>
</div>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Upcoming exams') }}</h2><a href="{{ route('student.exams') }}" class="ld-link">{{ __('All') }} {!! icon('arrow-right') !!}</a></div>
        @forelse ($exams as $x)
            <div class="lc-row">
                <span class="lc-row-n"><b>{{ num($x->questions_count) }}</b><small>{{ __('Qs') }}</small></span>
                <div class="lc-row-t"><strong>{{ $x->title }}</strong><small>{{ $x->starts_at ? local_date($x->starts_at, 'd M, h:i A') : __('Open now') }} · {{ __(':n min', ['n' => num($x->duration_minutes)]) }}</small></div>
                <a href="{{ route('exams.show', $x->slug) }}" class="tbtn tbtn-sm tbtn-green">{{ __('Start') }}</a>
            </div>
        @empty
            <p class="lc-empty">{{ __('No exams scheduled.') }}</p>
        @endforelse
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Recent results') }}</h2></div>
        @forelse ($attempts as $at)
            <a href="{{ route('exams.result', $at->attempt_code) }}" class="lc-row ld-res">
                <div class="lc-row-t"><strong>{{ \Illuminate\Support\Str::limit($at->exam?->title, 48) }}</strong><small>{{ local_date($at->submitted_at ?? $at->created_at, 'd M Y') }}</small></div>
                <b>{{ $at->resultVisible() ? num((float) $at->final_marks).'/'.num((float) $at->total_marks) : __('Pending') }}@if ($at->resultVisible() && $at->merit_position) <em>#{{ num($at->merit_position) }}</em>@endif</b>
            </a>
        @empty
            <p class="lc-empty">{{ __('Take a free model test to see your merit.') }} <a href="{{ route('exams.index') }}">{{ __('Free model tests') }}</a></p>
        @endforelse
    </section>
</div>

@if ($notices->isNotEmpty())
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Batch notices') }}</h2></div>
        @foreach ($notices as $n)
            <div class="lc-notice"><small>{{ __($n->categoryLabel()) }} · {{ local_date($n->publishedAt(), 'd M Y') }}</small><strong>@if ($n->is_public)<a href="{{ route('notices.show', $n->slug) }}" style="color:inherit">{{ $n->title }}</a>@else{{ $n->title }}@endif</strong></div>
        @endforeach
    </section>
@endif
@endsection
