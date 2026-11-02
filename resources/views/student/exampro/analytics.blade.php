@extends('layouts.student')
@section('title', __('Exam analytics'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush

@section('dash')
@php
    $fmt = fn ($s) => $s === null ? '-' : ($s >= 60 ? __(':m min :s sec', ['m' => num(intdiv($s, 60)), 's' => num($s % 60)]) : __(':s sec', ['s' => num($s)]));
    $pct = $a['percentile'];
    $weak = $a['topics']->filter(fn ($t) => $t['total'] >= 2 && $t['accuracy'] < 60)->take(6);
    if ($weak->isEmpty()) {
        $weak = $a['subjects']->filter(fn ($s) => $s['total'] >= 2 && $s['accuracy'] < 60)->take(4);
    }
@endphp
<div class="dash-head">
    <div><h1>{{ $exam->title }}</h1><p class="muted small">{{ __('Submitted :d', ['d' => local_date($attempt->submitted_at, 'd M Y, h:i A')]) }} · <code>{{ $attempt->attempt_code }}</code></p></div>
    <a href="{{ route('exams.result', $attempt->attempt_code) }}" class="btn btn-outline">{{ __('Answer sheet') }}</a>
</div>

<div class="ep-stats">
    <div><small>{{ __('Score') }}</small><b>{{ num((float) $attempt->final_marks) }}<span>/{{ num((float) $attempt->total_marks) }}</span></b><em>{{ num((float) $attempt->percentage) }}%@if ((float) $attempt->negative_marks > 0) · {{ __('-:n negative', ['n' => num((float) $attempt->negative_marks)]) }}@endif</em></div>
    <div><small>{{ __('Accuracy') }}</small><b>{{ num($a['accuracy']) }}%</b><em>{{ __(':c right, :w wrong, :s skipped', ['c' => num($attempt->correct), 'w' => num($attempt->wrong), 's' => num($attempt->unanswered)]) }}</em></div>
    <div><small>{{ __('Time per question') }}</small><b>{{ $fmt($a['avg_seconds']) }}</b><em>{{ __('Total :t', ['t' => $attempt->durationLabel()]) }}</em></div>
    <div><small>{{ __('Percentile') }}</small>@if ($pct)<b>{{ num($pct['value']) }}</b><em>{{ __('Ahead of :p% of :n candidates', ['p' => num($pct['value']), 'n' => num($pct['candidates'])]) }}@if ($attempt->merit_position) · {{ __('Merit :n', ['n' => num($attempt->merit_position)]) }}@endif</em>@else<b>-</b><em>{{ __('Shown once more students take this test') }}</em>@endif</div>
</div>

<div class="ep-grid2">
    <div class="panel">
        <div class="panel-head"><h2>{{ __('By subject') }}</h2></div>
        @foreach ($a['subjects'] as $s)
            <div class="ep-meter">
                <div class="ep-meter-t"><span>{{ $s['label'] }}</span><small>{{ num($s['correct']) }}/{{ num($s['total']) }} · {{ num($s['accuracy']) }}%</small></div>
                <div class="ep-meter-bar"><span class="{{ $s['accuracy'] < 50 ? 'is-low' : ($s['accuracy'] < 75 ? 'is-mid' : '') }}" style="width: {{ max(2, $s['accuracy']) }}%"></span></div>
            </div>
        @endforeach
    </div>

    <div class="panel">
        <div class="panel-head"><h2>{{ __('Weak topics') }}</h2></div>
        @forelse ($weak as $t)
            <div class="ep-weak">
                <div><strong>{{ $t['label'] }}</strong>@if (! empty($t['subject']))<small class="muted"> · {{ $t['subject'] }}</small>@endif<div class="small muted">{{ __(':c of :n right', ['c' => num($t['correct']), 'n' => num($t['total'])]) }}</div></div>
                @if ($t['subject_id'])<a href="{{ route('qb.subject', array_filter(['id' => $t['subject_id'], 'topic' => $t['topic']])) }}" class="btn btn-sm btn-outline">{{ __('Practise') }}</a>@endif
            </div>
        @empty
            <p class="muted">{{ __('No weak topic stands out in this test. Keep the same pace on the next one.') }}</p>
        @endforelse
    </div>
</div>

@if ($pct)
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Compared with others') }}</h2></div>
        <div class="ep-compare">
            <div><small>{{ __('You') }}</small><b>{{ num((float) $attempt->final_marks) }}</b></div>
            <div><small>{{ __('Average') }}</small><b>{{ num($pct['avg']) }}</b></div>
            <div><small>{{ __('Highest') }}</small><b>{{ num($pct['top']) }}</b></div>
        </div>
    </div>
@endif

@if ($a['history']->count() > 1)
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Your progress') }}</h2><small class="muted">{{ __('Last :n tests of this kind', ['n' => num($a['history']->count())]) }}</small></div>
        <div class="ep-history">
            @foreach ($a['history'] as $h)
                <a href="{{ route('student.exampro.analytics', $h->id) }}" class="ep-hbar {{ $h->id === $attempt->id ? 'is-this' : '' }}" title="{{ $h->exam?->title }}">
                    <span class="ep-hbar-v" style="height: {{ max(3, (float) $h->percentage) }}%"></span>
                    <b>{{ num((int) round((float) $h->percentage)) }}%</b>
                    <small>{{ local_date($h->submitted_at, 'd M') }}</small>
                </a>
            @endforeach
        </div>
    </div>
@endif

<div class="panel">
    <div class="panel-head"><h2>{{ __('Question by question') }}</h2></div>
    <div class="table-wrap">
        <table class="table ep-table">
            <thead><tr><th class="num">#</th><th>{{ __('Subject / topic') }}</th><th>{{ __('Result') }}</th><th class="num">{{ __('Marks') }}</th><th class="num">{{ __('Time') }}</th></tr></thead>
            <tbody>
            @foreach ($a['rows'] as $r)
                <tr>
                    <td class="num">{{ num($r['n']) }}</td>
                    <td>{{ $r['subject'] }}@if ($r['topic'])<div class="small muted">{{ $r['topic'] }}</div>@endif</td>
                    <td>@if (! $r['answered'])<span class="tag">{{ __('Skipped') }}</span>@elseif ($r['correct'] === null)<span class="tag tag-blue">{{ __('Written') }}</span>@elseif ($r['correct'])<span class="tag tag-green">{{ __('Right') }}</span>@else<span class="tag tag-red">{{ __('Wrong') }}</span>@endif</td>
                    <td class="num">{{ num($r['marks']) }}</td>
                    <td class="num">{{ $fmt($r['seconds']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
