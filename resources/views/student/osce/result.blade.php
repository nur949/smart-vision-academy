@extends('layouts.student')
@section('title', __('OSCE result'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-osce.css') }}?v={{ filemtime(public_path('assets/site/mod-osce.css')) }}">@endpush

@section('dash')
@php
    $level = fn ($p) => $p < 50 ? 'is-low' : ($p < 70 ? 'is-mid' : '');
    $weak = collect($types)->filter(fn ($t) => $t['percentage'] < (int) ($attempt->exam?->pass_percent ?? 60));
    $ratings = $attempt->stations->whereNotNull('global_rating');
    $markLabel = ['done' => __('Done'), 'partial' => __('Partly'), 'not' => __('Not done')];
@endphp
<div class="dash-head">
    <div>
        <h1>{{ $attempt->exam?->title ?? __('OSCE result') }}</h1>
        <p class="muted small">{{ $attempt->mode === 'examined' ? __('Marked by :name', ['name' => $attempt->examiner?->name ?? __('an examiner')]) : __('Practice, self or peer marked') }} · {{ local_date($attempt->completed_at, 'd M Y, h:i A') }} · <code>{{ $attempt->code }}</code></p>
    </div>
    <div class="os-actions">
        <a href="{{ route('student.osce.results') }}" class="btn btn-outline">{{ __('All results') }}</a>
        @if ($attempt->exam && $attempt->exam->isPractice())<a href="{{ $attempt->exam->url() }}" class="btn btn-primary">{{ __('Try again') }}</a>@endif
    </div>
</div>

<div class="os-stats">
    <div><small>{{ __('Overall') }}</small><b class="{{ $attempt->passed ? 'os-pass' : 'os-fail' }}">{{ $attempt->passed ? __('Pass') : __('Not yet') }}</b><em>{{ __('Pass mark :p%', ['p' => num((int) ($attempt->exam?->pass_percent ?? 60))]) }}</em></div>
    <div><small>{{ __('Score') }}</small><b>{{ num((float) $attempt->percentage) }}%</b><em>{{ num((float) $attempt->score) }} / {{ num((float) $attempt->total) }}</em></div>
    <div><small>{{ __('Stations passed') }}</small><b>{{ num($attempt->stations_passed) }}/{{ num($attempt->stations->count()) }}</b><em>{{ __('Each station has its own pass mark') }}</em></div>
    <div><small>{{ __('Average global rating') }}</small>@if ($ratings->isNotEmpty())<b>{{ num(round($ratings->avg('global_rating'), 1)) }}</b><em>{{ __('Out of :n', ['n' => num((int) $ratings->max(fn ($s) => $s->snap('rating_max', 5)))]) }}</em>@else<b>-</b><em>{{ __('Not rated') }}</em>@endif</div>
</div>

<div class="os-grid2">
    <div class="panel">
        <div class="panel-head"><h2>{{ __('By kind of station') }}</h2></div>
        @foreach ($types as $t)
            <div class="os-meter">
                <div class="os-meter-t"><span>{{ __($t['label']) }}</span><small>{{ num($t['score']) }}/{{ num($t['total']) }} · {{ num($t['percentage']) }}%</small></div>
                <div class="os-bar"><span class="{{ $level($t['percentage']) }}" style="width: {{ max(2, min(100, $t['percentage'])) }}%"></span></div>
            </div>
        @endforeach
    </div>
    <div class="panel">
        <div class="panel-head"><h2>{{ __('What to practise next') }}</h2></div>
        @if ($weak->isNotEmpty())
            <p>{{ __('These kinds of station are below the pass mark:') }} <strong>{{ $weak->map(fn ($t) => __($t['label']))->implode(', ') }}</strong>.</p>
            <p class="muted small">{{ __('Open each station below to see the items you missed, then practise them with the skills checklists.') }}</p>
        @else
            <p>{{ __('Every kind of station is at or above the pass mark. Keep the same standard and try a timed run again.') }}</p>
        @endif
        <p><a href="{{ route('tools.clinical.show', 'osce') }}" class="link-arrow">{{ __('OSCE skills checklists') }} {!! icon('arrow-right') !!}</a></p>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ __('Station by station') }}</h2></div>
    <div class="os-station-res">
        @foreach ($attempt->stations as $s)
            <details>
                <summary>
                    <span><strong>{{ num($s->position) }}. {{ $s->snap('title') }}</strong><small>{{ __($s->typeLabel()) }}@if ($s->phase === 'missed') · {{ __('Not attempted') }}@elseif ($s->timed_out) · {{ __('Time ran out') }}@endif @if ($s->global_rating) · {{ __('Global rating :r', ['r' => num($s->global_rating)]) }}@endif</small></span>
                    <b class="{{ $s->passed ? 'os-pass' : 'os-fail' }}">{{ num((float) $s->score) }}/{{ num((float) $s->total) }} · {{ num((float) $s->percentage) }}%</b>
                </summary>
                @if ($s->comment)<p class="os-comment">{{ $s->comment }}</p>@endif
                <ol class="os-items">
                    @foreach ($s->items() as $i => $item)
                        @php $m = $s->markFor($i) ?? 'not'; @endphp
                        <li class="os-item">
                            <div class="os-item-t"><span class="os-n">{{ num($i + 1) }}</span><span>{{ $item['label'] }}</span></div>
                            <span class="os-mk is-{{ $m }}">{{ $markLabel[$m] ?? $markLabel['not'] }}</span>
                        </li>
                    @endforeach
                </ol>
            </details>
        @endforeach
    </div>
</div>

@if ($history->count() > 1)
    <div class="panel">
        <div class="panel-head"><h2>{{ __('Your progress on this circuit') }}</h2></div>
        <div class="os-trend">
            @foreach ($history as $h)
                <a href="{{ route('student.osce.result', $h->code) }}" class="{{ $h->id === $attempt->id ? 'is-this' : '' }}" title="{{ local_date($h->completed_at, 'd M Y') }}">
                    <b>{{ num((int) round((float) $h->percentage)) }}%</b>
                    <span style="height: {{ max(3, (float) $h->percentage) }}%"></span>
                    <small>{{ local_date($h->completed_at, 'd M') }}</small>
                </a>
            @endforeach
        </div>
    </div>
@endif
@endsection
