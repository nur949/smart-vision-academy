@extends('layouts.site')
@section('title', __('My progress'))
@php
    $duration = function (int $seconds) {
        $minutes = intdiv($seconds, 60);

        return $minutes >= 60
            ? __(':h h :m min', ['h' => num(intdiv($minutes, 60)), 'm' => num($minutes % 60)])
            : __(':n min', ['n' => num($minutes)]);
    };
@endphp
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('My progress') }}</span></nav><h1>{{ __('My progress') }}</h1></div></section>
<section class="tl-body qb-body qb-progress"><div class="container">
<div class="lc-stats">
<div><small>{{ __('Reading completion') }}</small><strong>{{ num($stats['reading']) }}%</strong><em>{{ num($stats['read']) }} / {{ num($stats['total']) }}</em></div>
<div><small>{{ __('Answer accuracy') }}</small><strong>{{ $stats['accuracy'] !== null ? num($stats['accuracy']).'%' : '-' }}</strong><em>{{ num($stats['answered']) }} {{ __('answered') }}</em></div>
<div><small>{{ __('Tests completed') }}</small><strong>{{ num($stats['tests']) }}</strong><em>@if ($stats['test_accuracy'] !== null){{ __(':n% correct in tests', ['n' => num($stats['test_accuracy'])]) }}@else<a href="{{ route('practice.index') }}">{{ __('Take a mock test') }}</a>@endif</em></div>
<div><small>{{ __('Wrong questions') }}</small><strong>{{ num($stats['mistakes']) }}</strong><em><a href="{{ route('qb.mistakes') }}">{{ __('Revise') }}</a></em></div>
</div>
<div class="lc-stats qb-study">
<div><small>{{ __('Study time today') }}</small><strong>{{ $duration($stats['today']) }}</strong></div>
<div><small>{{ __('This week') }}</small><strong>{{ $duration($stats['week']) }}</strong></div>
<div><small>{{ __('Total study time') }}</small><strong>{{ $duration($stats['study_total']) }}</strong></div>
<div><small>{{ __('Bookmarks') }}</small><strong>{{ num($stats['bookmarks']) }}</strong><em><a href="{{ route('qb.bookmarks') }}">{{ __('View') }}</a></em></div>
</div>
<p class="qb-study-note">{{ __('Study time counts only while a Question Bank page is open and you are active on it.') }}</p>

<section class="lc-block"><div class="lc-block-head"><h2>{{ __('Continue practice') }}</h2></div>
@foreach ($openAttempts as $a)
<a href="{{ route('exams.take', $a->token) }}" class="ld-course"><span class="ld-course-body"><strong>{{ $a->exam?->is_practice ? __('Custom practice set') : $a->exam?->title }}</strong><small>{{ __('Started :d', ['d' => local_date($a->started_at, 'd M, h:i A')]) }} · {{ __(':n min left', ['n' => num((int) ceil($a->secondsLeft() / 60))]) }}</small></span><span class="tbtn tbtn-red tbtn-sm">{!! icon('play') !!} {{ __('Resume') }}</span></a>
@endforeach
@foreach ($recent as $r)<a href="{{ route('qb.fast.run', ['subject' => $r['id']]) }}" class="ld-course"><span class="ld-course-body"><strong>{{ __($r['subject']) }}</strong><small>{{ __('Fast practice') }} · {{ local_date($r['last'], 'd M, h:i A') }}</small></span><span class="tbtn tbtn-ghostdark tbtn-sm">{!! icon('play') !!} {{ __('Continue') }}</span></a>@endforeach
@if ($openAttempts->isEmpty() && $recent->isEmpty())<p class="lc-empty">{{ __('Nothing in progress.') }} <a href="{{ route('qb.fast') }}">{{ __('Start fast practice') }}</a> {{ __('or') }} <a href="{{ route('practice.index') }}">{{ __('build a mock test') }}</a>.</p>@endif
</section>

<section class="lc-block"><div class="lc-block-head"><h2>{{ __('Recent activity') }}</h2>@if (Route::has('student.exams'))<a href="{{ route('student.exams') }}" class="qb-more">{{ __('All attempts') }} {!! icon('arrow-right') !!}</a>@endif</div>
@foreach ($recentAttempts as $a)
<a href="{{ route('exams.result', $a->attempt_code) }}" class="ld-course"><span class="ld-course-body"><strong>{{ $a->exam?->is_practice ? __('Custom practice set') : $a->exam?->title }}</strong><small>{{ local_date($a->submitted_at ?? $a->updated_at, 'd M, h:i A') }} · {{ __(':c correct, :w wrong', ['c' => num($a->correct), 'w' => num($a->wrong)]) }}</small></span><b class="qb-score">{{ $a->exam && $a->resultVisible() ? num((float) $a->final_marks).' / '.num((float) $a->total_marks) : __('Awaiting result') }}</b></a>
@endforeach
@foreach ($practiceDays as $d)
<div class="ld-course"><span class="ld-course-body"><strong>{{ __('Fast practice') }}</strong><small>{{ local_date($d->day, 'd M Y') }}</small></span><b class="qb-score">{{ __(':c of :a correct', ['c' => num($d->correct), 'a' => num($d->answered)]) }}</b></div>
@endforeach
@if ($recentAttempts->isEmpty() && $practiceDays->isEmpty())<p class="lc-empty">{{ __('Your tests and practice sessions will show here.') }}</p>@endif
</section>

<section class="lc-block qb-prog-list"><div class="lc-block-head"><h2>{{ __('Subject progress') }}</h2><small class="muted">{{ __('Reading and accuracy are separate') }}</small></div>
@forelse ($rows as $r)
<div class="ld-acc"><div><span>{{ __($r['name']) }}</span><b>{{ num($r['read_pct']) }}% {{ __('read') }}@if ($r['accuracy'] !== null) · {{ num($r['accuracy']) }}% {{ __('accuracy') }}@endif</b></div><span class="ld-acc-bar"><span class="good" style="width:{{ $r['read_pct'] }}%"></span></span></div>
@empty<p class="lc-empty">{{ __('Start reading and practising to see progress.') }}</p>@endforelse
</section>
</div></section>
@endsection
