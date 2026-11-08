@extends('layouts.student')
@section('title', __('My dashboard'))

@php
    $first = \Illuminate\Support\Str::before($user->name, ' ') ?: $user->name;
    $a = $analytics;
    $in = $insights;
    $sum = $in['sum'];
    $spark = \App\Support\Analytics::sparkline($a['trend']);
    $fmtTime = function (int $sec) {
        $h = intdiv($sec, 3600); $m = intdiv($sec % 3600, 60);
        return $h ? __(':h h :m min', ['h' => num($h), 'm' => num($m)]) : ($m ? __(':m min', ['m' => num($m)]) : __(':s sec', ['s' => num($sec)]));
    };
    $delta = function (?int $pct) {
        if ($pct === null) { return ''; }
        $cls = $pct > 0 ? 'up' : ($pct < 0 ? 'down' : '');
        return '<span class="sd-delta '.$cls.'">'.($pct > 0 ? '+' : '').e(num($pct)).'% <small>'.e(__('vs previous')).'</small></span>';
    };
    $quick = array_values(array_filter([
        Route::has('qb.fast') ? ['qb.fast', 'clipboard-check', 'Practice', 'violet'] : null,
        ['qb.hub', 'book-open', 'Question Bank', 'blue'],
        Route::has('engage.leaderboard') ? ['engage.leaderboard', 'trophy', 'Leaderboard', 'gold'] : null,
        Route::has('exampro.daily') ? ['exampro.daily', 'zap', 'Daily MCQ', 'pink'] : null,
        ['exams.index', 'timer', 'Exams', 'green'],
        Route::has('student.flashcards') ? ['student.flashcards', 'layers', 'Flashcards', 'violet'] : null,
        ['books.index', 'book', 'Books', 'orange'],
        Route::has('gk.index') ? ['gk.index', 'globe', 'GK', 'blue'] : null,
        Route::has('tools.index') ? ['tools.index', 'ruler', 'Study Tools', 'green'] : null,
    ]));
    // Engagement chart geometry (viewBox 600 x 190).
    $series = $in['series'];
    $n = max(1, count($series));
    $maxMin = max(10, collect($series)->max('minutes'));
    $maxAns = max(10, collect($series)->max('answered'));
    $cw = 560 / $n;
    $pts = collect($series)->values()->map(fn ($s, $i) => round(30 + $i * $cw + $cw / 2, 1).','.round(160 - $s['answered'] / $maxAns * 140, 1))->implode(' ');
    $acc = $sum['accuracy'];
    $donutTotal = max(1, $sum['correct'] + $sum['wrong'] + $sum['skipped']);
    $seg = fn ($v) => round($v / $donutTotal * 100, 2);
@endphp

@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-studentdash.css') }}?v={{ filemtime(public_path('assets/site/mod-studentdash.css')) }}">@endpush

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

@foreach ($enrollments->where('status', 'unpaid') as $e)
    <div class="alert alert-warn sd-alert">
        <div><strong>{{ $e->course->label() }}</strong> · <code>{{ $e->enrollment_no }}</code><br>{{ __('Your seat is saved. Pay :amount online to open your classes.', ['amount' => money($e->amount)]) }}</div>
        <a href="{{ route('payment.enrollment', $e) }}" class="tbtn tbtn-sm tbtn-green">{{ __('Pay online now') }}</a>
    </div>
@endforeach
@foreach ($enrollments->whereIn('status', ['pending', 'correction', 'rejected']) as $e)
    <div class="alert sd-alert {{ $e->status === 'correction' ? 'alert-warn' : ($e->status === 'rejected' ? 'alert-error' : 'alert-info') }}">
        <div>
            <strong>{{ $e->course->label() }}</strong> · <code>{{ $e->enrollment_no }}</code><br>
            @if ($e->status === 'pending') {{ __('Payment submitted. We are verifying it and will open your classes soon.') }}
            @elseif ($e->status === 'correction') {{ __('Please correct your payment details. Note: :note', ['note' => $e->remarks]) }}
            @else {{ __('Not approved.') }} {{ $e->remarks }} @endif
        </div>
        @if ($e->isEditable())<a href="{{ route('student.enrollments.edit', $e) }}" class="tbtn tbtn-sm {{ $e->status === 'correction' ? 'tbtn-red' : 'tbtn-ghostdark' }}">{{ $e->status === 'correction' ? __('Fix payment details') : __('View application') }}</a>@endif
    </div>
@endforeach

{{-- Shortcuts and streak --}}
<div class="sd-top">
    <nav class="sd-quick" aria-label="{{ __('Shortcuts') }}">
        @foreach ($quick as [$route, $ic, $label, $tone])
            <a href="{{ route($route) }}" class="sd-q sd-t-{{ $tone }}"><span>{!! icon($ic) !!}</span>{{ __($label) }}</a>
        @endforeach
    </nav>
    <div class="sd-side">
    @if ($xp)
        @php $lg = $xp['league']; @endphp
        <a href="{{ route('student.league') }}" class="sd-league xl-tier-{{ $lg['key'] }}">
            <span class="sd-league-ic" aria-hidden="true">{!! icon('shield') !!}</span>
            <span class="sd-league-main">
                <small>{{ __(':league League', ['league' => __($lg['name'])]) }}</small>
                <b>{{ num($xp['xp']) }} <em>XP</em></b>
                <span>{{ $xp['rank'] ? __('#:rank of :n this week', ['rank' => num($xp['rank']), 'n' => num($xp['members'])]) : __('Earn XP this week to get a rank') }}</span>
            </span>
            @if ($lg['next'])
                <span class="sd-league-bar" role="img" aria-label="{{ __(':n XP to :league', ['n' => num($lg['to_next']), 'league' => __($lg['next_name'])]) }}"><span style="width: {{ $lg['pct'] }}%"></span></span>
            @endif
        </a>
    @endif
    @if ($in['streak'])
        <a href="{{ Route::has('student.streak') ? route('student.streak') : '#' }}" class="sd-streak {{ $in['streak']['active_today'] ? 'is-on' : '' }}">
            <span class="sd-flame" aria-hidden="true">{!! icon('zap') !!}</span>
            <span class="sd-streak-main">
                <small>{{ __('Current streak') }}</small>
                <b>{{ num($in['streak']['current']) }} <em>{{ __('days') }}</em></b>
                <span>{{ $in['streak']['active_today'] ? __('Done for today. Keep it going tomorrow.') : __('Practise some MCQs today to keep your streak.') }}</span>
            </span>
            <span class="sd-streak-side">
                @if ($in['rank'])<em>{{ __('Rank #:n this week', ['n' => num($in['rank']['rank'] ?? $in['rank']['position'] ?? 0)]) }}</em>@endif
                <small>{{ __('Best: :n days', ['n' => num($in['streak']['longest'])]) }}</small>
            </span>
        </a>
    @endif
    </div>
</div>

{{-- Today's live class --}}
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
    @if ($active->isNotEmpty() && $upcomingLive->isNotEmpty())
        <div class="lc-live ld-nolive">
            <span class="lc-live-ic">{!! icon('live') !!}</span>
            <div class="lc-live-t"><small>{{ __("Today's live class") }}</small><strong>{{ __('No live class today') }}</strong><span>{{ __('Next: :t, :d', ['t' => $upcomingLive->first()->title, 'd' => local_date($upcomingLive->first()->live_at, 'd M, h:i A')]) }}</span></div>
        </div>
    @endif
@endforelse

{{-- Study stats for the chosen period --}}
<section class="sd-stats" id="dash-stats" x-data="ajaxRegion" :class="busyClass">
    <div class="sd-head">
        <h2>{{ __('Your study, last :n days', ['n' => num($in['days'])]) }}</h2>
        <nav class="sd-range" aria-label="{{ __('Period') }}">
            @foreach (\App\Services\StudentInsights::RANGES as $r)
                <a href="{{ route('student.dashboard', ['range' => $r]) }}#dash-stats" class="{{ $in['days'] === $r ? 'active' : '' }}" @if ($in['days'] === $r) aria-current="true" @endif>{{ num($r) }}{{ is_bn() ? 'দি' : 'D' }}</a>
            @endforeach
        </nav>
    </div>
    <div class="sd-grid">
        <div class="sd-minis">
        <div class="sd-card sd-mini">
            <div class="sd-card-h"><span>{{ __('Study time') }}</span>{!! icon('clock') !!}</div>
            <b>{{ $fmtTime($sum['seconds']) }}</b>
            {!! $delta($in['change']['seconds']) !!}
            <small>{{ __('Active on :n of :d days', ['n' => num($in['activeDays']), 'd' => num($in['days'])]) }}</small>
        </div>
        <div class="sd-card sd-mini">
            <div class="sd-card-h"><span>{{ __('Exams taken') }}</span>{!! icon('timer') !!}</div>
            <b>{{ num($sum['exams']) }}</b>
            {!! $delta($in['change']['exams']) !!}
            <small>{{ __(':n MCQs answered', ['n' => num($sum['answered'])]) }} {!! $delta($in['change']['answered']) !!}</small>
        </div>
        </div>
        <div class="sd-card sd-acc">
            <div class="sd-card-h"><span>{{ __('Accuracy') }}</span>@if (Route::has('qb.mistakes'))<a href="{{ route('qb.mistakes') }}" aria-label="{{ __('Wrong questions') }}">{!! icon('arrow-right') !!}</a>@endif</div>
            <div class="sd-donut-wrap">
                <svg class="sd-donut" viewBox="0 0 42 42" role="img" aria-label="{{ __('Accuracy') }} {{ $acc !== null ? $acc.'%' : '-' }}">
                    <circle cx="21" cy="21" r="15.9" class="bg"/>
                    @if ($sum['answered'] || $sum['skipped'])
                        <circle cx="21" cy="21" r="15.9" class="ok" stroke-dasharray="{{ $seg($sum['correct']) }} {{ 100 - $seg($sum['correct']) }}" stroke-dashoffset="25"/>
                        <circle cx="21" cy="21" r="15.9" class="bad" stroke-dasharray="{{ $seg($sum['wrong']) }} {{ 100 - $seg($sum['wrong']) }}" stroke-dashoffset="{{ 25 - $seg($sum['correct']) }}"/>
                        <circle cx="21" cy="21" r="15.9" class="skip" stroke-dasharray="{{ $seg($sum['skipped']) }} {{ 100 - $seg($sum['skipped']) }}" stroke-dashoffset="{{ 25 - $seg($sum['correct']) - $seg($sum['wrong']) }}"/>
                    @endif
                </svg>
                <span class="sd-donut-v"><b>{{ $acc !== null ? num($acc).'%' : '-' }}</b><small>{{ __('correct') }}</small></span>
            </div>
            <ul class="sd-legend">
                <li><i class="ok"></i>{{ num($sum['correct']) }} {{ __('right') }}</li>
                <li><i class="bad"></i>{{ num($sum['wrong']) }} {{ __('wrong') }}</li>
                <li><i class="skip"></i>{{ num($sum['skipped']) }} {{ __('skipped') }}</li>
            </ul>
        </div>
        <div class="sd-card sd-chart">
            <div class="sd-card-h"><span>{{ __('Daily activity') }}</span>
                <span class="sd-key"><i class="bar"></i>{{ __('Minutes') }} <i class="line"></i>{{ __('MCQs') }}</span></div>
            @if ($sum['seconds'] || $sum['answered'])
                <svg viewBox="0 0 600 190" class="sd-chart-svg" role="img" aria-label="{{ __('Daily activity') }}" preserveAspectRatio="none">
                    @foreach ([0, 0.5, 1] as $g)<line x1="30" x2="590" y1="{{ 160 - $g * 140 }}" y2="{{ 160 - $g * 140 }}" class="grid"/>@endforeach
                    @foreach ($series as $i => $s)
                        @php $h = $s['minutes'] / $maxMin * 140; $x = 30 + $i * $cw + $cw * 0.18; @endphp
                        <rect x="{{ round($x, 1) }}" y="{{ round(160 - $h, 1) }}" width="{{ round($cw * 0.64, 1) }}" height="{{ round(max($h, $s['minutes'] ? 2 : 0), 1) }}" rx="2" class="bar"><title>{{ local_date($s['date'], 'd M') }}: {{ num($s['minutes']) }} {{ __('min') }}, {{ num($s['answered']) }} MCQ</title></rect>
                        @if ($n <= 15 || $i % 3 === 0)<text x="{{ round(30 + $i * $cw + $cw / 2, 1) }}" y="182" class="lbl">{{ local_date($s['date'], 'd') }}</text>@endif
                    @endforeach
                    <polyline points="{{ $pts }}" class="line"/>
                    <text x="0" y="24" class="lbl ax">{{ num($maxMin) }}m</text>
                    <text x="0" y="163" class="lbl ax">0</text>
                </svg>
            @else
                <div class="sd-empty">{!! icon('bar-chart') !!}<p>{{ __('No study logged in this period. Practise a few MCQs or watch a lesson and it will show here.') }}</p>@if (Route::has('qb.fast'))<a href="{{ route('qb.fast') }}" class="tbtn tbtn-sm tbtn-purple">{{ __('Start practising') }}</a>@endif</div>
            @endif
        </div>
    </div>
</section>

{{-- Missions --}}
<section class="lc-block sd-missions-block">
    <div class="lc-block-head"><h2>{{ __('Missions') }}</h2>@if (Route::has('student.achievements'))<a href="{{ route('student.achievements') }}" class="ld-link">{{ __('Achievements') }} {!! icon('arrow-right') !!}</a>@endif</div>
    <div class="sd-missions">
        @foreach ($in['missions'] as $m)
            <a href="{{ Route::has($m['route']) ? route($m['route']).($m['anchor'] ?? '') : '#' }}" class="sd-mission {{ $m['pct'] >= 100 ? 'is-done' : '' }}">
                <span class="sd-mission-ic">{!! icon($m['pct'] >= 100 ? 'check-circle' : $m['icon']) !!}</span>
                <span class="sd-mission-t"><strong>{{ __($m['title']) }}</strong><small><em class="sd-tag">{{ __($m['period']) }}</em> {{ __('Progress: :d of :g', ['d' => num(min($m['done'], $m['goal'])), 'g' => num($m['goal'])]) }}</small></span>
                <span class="sd-bar"><span style="width: {{ $m['pct'] }}%"></span></span>
            </a>
        @endforeach
    </div>
</section>

{{-- Courses --}}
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

{{-- Subjects and recent activity --}}
<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Subjects report') }}</h2>@if (Route::has('qb.progress'))<a href="{{ route('qb.progress') }}" class="ld-link">{{ __('Details') }} {!! icon('arrow-right') !!}</a>@endif</div>
        @forelse ($in['subjects'] as $s)
            <details class="sd-subj">
                <summary>
                    <span class="sd-subj-n">{{ $s['name'] }}</span>
                    <b class="{{ $s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '') }}">{{ num($s['pct']) }}%</b>
                    {!! icon('chevron-down', 'icon caret') !!}
                    <span class="sd-bar sd-bar-full"><span class="{{ $s['pct'] >= 70 ? 'good' : ($s['pct'] < 50 ? 'bad' : '') }}" style="width: {{ $s['pct'] }}%"></span></span>
                </summary>
                <div class="sd-subj-d">
                    <span>{{ __(':n answered', ['n' => num($s['total'])]) }}</span><span class="ok">{{ __(':n right', ['n' => num($s['correct'])]) }}</span><span class="bad">{{ __(':n wrong', ['n' => num($s['wrong'])]) }}</span>
                    @if (Route::has('qb.fast.run'))<a href="{{ route('qb.fast.run', ['subject' => $s['id']]) }}" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Practise this subject') }}</a>@endif
                </div>
            </details>
        @empty
            <p class="lc-empty">{{ __('Answer a few MCQs to see your accuracy by subject.') }}</p>
        @endforelse
        @if ($a['weak']->isNotEmpty())
            <h3 class="ld-h3">{{ __('Weak topics') }}</h3>
            @foreach ($a['weak'] as $w)<div class="ld-weak"><span>{{ __($w['name']) }}</span><b>{{ num($w['pct']) }}%</b></div>@endforeach
        @endif
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Recent activity') }}</h2></div>
        @forelse ($in['recent'] as $r)
            <div class="sd-act">
                <span class="sd-act-ic sd-t-{{ $r['tone'] }}">{!! icon($r['icon']) !!}</span>
                <span class="sd-act-t"><strong>{{ $r['title'] }}</strong>@if (! empty($r['detail']))<small>{{ \Illuminate\Support\Str::limit($r['detail'], 60) }}</small>@endif</span>
                <span class="sd-act-r">@if (! empty($r['badge']))<em>{{ $r['badge'] }}</em>@endif<small>{{ $r['when']->locale(app()->getLocale())->diffForHumans() }}</small></span>
            </div>
        @empty
            <p class="lc-empty">{{ __('Your lessons, exams and practice will appear here.') }}</p>
        @endforelse
    </section>
</div>

{{-- Exams and results --}}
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
        <div class="lc-block-head"><h2>{{ __('Recent results') }}</h2>@if ($a['rank'])<small class="muted">{{ __('Latest merit: #:p of :o', ['p' => num($a['rank']['position']), 'o' => num($a['rank']['of'])]) }}</small>@endif</div>
        @if ($spark)
            <svg class="ld-spark" viewBox="0 0 300 80" preserveAspectRatio="none" role="img" aria-label="{{ __('Score trend') }}">
                <line x1="0" y1="40" x2="300" y2="40" class="mid"/>
                <polyline points="{{ $spark }}"/>
                @foreach (explode(' ', $spark) as $pt)@php [$x, $y] = explode(',', $pt); @endphp<circle cx="{{ $x }}" cy="{{ $y }}" r="3"/>@endforeach
            </svg>
        @endif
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
