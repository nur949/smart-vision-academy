@extends('layouts.qb')
@section('title', __('Fast practice'))
@section('description', __('Pick a subject or topic and answer with instant feedback. No timer.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.practice-tabs', ['active' => 'fast'])

@if ($current)
    @php $sid = $current['subject']->id; @endphp
    <div class="qx-fast-head">
        <a href="{{ route('qb.fast') }}" class="qx-back" aria-label="{{ __('All subjects') }}">{!! icon('arrow-left') !!}</a>
        <h1>{{ $current['subject']->label() }}</h1>
        <a href="{{ route('qb.fast.run', ['subject' => $sid]) }}" class="qx-fast-all">{!! icon('play') !!} {{ __('Practise all') }}</a>
    </div>
    <div class="qx-tiles">
        @foreach ($current['topics'] as $topic => $n)
            @php $d = $done[$sid]['topics'][$topic] ?? 0; @endphp
            <a href="{{ route('qb.fast.run', ['subject' => $sid, 'topic' => $topic === __('General') ? '' : $topic]) }}" class="qx-tile">
                <span class="qx-tile-ic">{!! icon('book-open') !!}</span>
                <span class="qx-tile-t"><strong>{{ $topic }}</strong><small>{{ num($d) }}/{{ num($n) }} MCQ</small></span>
                @if ($d > 0 && $d < $n)<span class="qx-tile-go">{!! icon('play') !!}</span>@else{!! icon('chevron-right', 'icon qx-tile-chev') !!}@endif
                <span class="qx-tile-bar"><span style="width: {{ $n ? min(100, round($d / $n * 100)) : 0 }}%"></span></span>
            </a>
        @endforeach
    </div>
@else
    <div class="qx-fast-head"><h1>{{ __('Choose a subject') }}</h1></div>
    @if (! $tree)
        <div class="qx-empty">{!! icon('timer') !!}<p>{{ __('No practice questions yet') }}</p></div>
    @else
        <div class="qx-fgroups">
            @foreach ($groups as $group)
                <section aria-labelledby="qx-fg-{{ $loop->index }}">
                    <h2 class="qx-fgroup-h" id="qx-fg-{{ $loop->index }}">{{ $group['title'] }} <small>{{ trans_choice(':n subject|:n subjects', $group['items']->count(), ['n' => num($group['items']->count())]) }}</small></h2>
                    <div class="qx-tiles">
                        @foreach ($group['items'] as $r)
                            @php $sid = $r['subject']->id; $d = $done[$sid]['total'] ?? 0; @endphp
                            <a href="{{ route('qb.fast', ['subject' => $sid]) }}" class="qx-tile">
                                <span class="qx-tile-ic">{!! icon('book-open') !!}</span>
                                <span class="qx-tile-t"><strong>{{ $r['subject']->label() }}</strong><small>{{ num($d) }}/{{ num($r['total']) }} MCQ · {{ trans_choice(':n topic|:n topics', count($r['topics']), ['n' => num(count($r['topics']))]) }}</small></span>
                                {!! icon('chevron-right', 'icon qx-tile-chev') !!}
                                <span class="qx-tile-bar"><span style="width: {{ $r['total'] ? min(100, round($d / $r['total'] * 100)) : 0 }}%"></span></span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @endif
@endif
<p class="qx-fast-note">{{ __('No timer. Each answer shows right away and your progress is saved, so you can stop and continue later.') }}</p>
@endsection
