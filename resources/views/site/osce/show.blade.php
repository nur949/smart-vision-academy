@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $exam->title)
@section('description', \Illuminate\Support\Str::limit((string) ($exam->description ?: __('OSCE practice circuit')), 160))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-osce.css') }}?v={{ filemtime(public_path('assets/site/mod-osce.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-osce.js') }}?v={{ filemtime(public_path('assets/site/mod-osce.js')) }}" defer></script>@endpush
@php
    $stationMinutes = (int) $stations->sum('duration_minutes');
    $readingTotal = (int) ceil($exam->readingSeconds() * $stations->count() / 60);
@endphp
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), 'OSCE' => route('osce.index'), $exam->title => null], 'title' => $exam->title, 'text' => $exam->isPractice() ? 'Practice circuit for self or peer assessment.' : 'Examined circuit: a staff examiner marks every station.'])
<section class="page-body os-page"><div class="container">

@if ($errors->has('osce'))<div class="os-note is-error" role="alert">{{ $errors->first('osce') }}</div>@endif

<div class="os-summary">
    <div><small>{{ __('Stations') }}</small><b>{{ num($stations->count()) }}</b></div>
    <div><small>{{ __('Total time') }}</small><b>{{ __(':m min', ['m' => num($stationMinutes + $readingTotal)]) }}</b></div>
    <div><small>{{ __('Reading time per station') }}</small><b>{{ __(':s sec', ['s' => num($exam->readingSeconds())]) }}</b></div>
    <div><small>{{ __('Pass mark') }}</small><b>{{ num((int) $exam->pass_percent) }}%</b></div>
</div>

<div class="os-layout">
    <div>
        @if ($exam->description)<p class="os-lead">{{ $exam->description }}</p>@endif
        <h2 class="os-h2">{{ __('Stations in order') }}</h2>
        <ol class="os-stations">
            @foreach ($stations as $i => $s)
                <li>
                    <span class="os-n">{{ num($i + 1) }}</span>
                    <div><strong>{{ $s->title }}</strong><small>{{ __($s->typeLabel()) }}</small></div>
                    <div class="os-side">
                        <span>{{ __(':m min', ['m' => num((int) $s->duration_minutes)]) }}</span>
                        <a href="{{ $s->url() }}">{{ __('Study checklist') }}</a>
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($attempts->isNotEmpty())
            <h2 class="os-h2">{{ __('Your attempts') }}</h2>
            <div class="os-table-wrap">
                <table class="os-table">
                    <thead><tr><th>{{ __('Date') }}</th><th>{{ __('Mode') }}</th><th class="num">{{ __('Score') }}</th><th>{{ __('Result') }}</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($attempts as $a)
                        <tr>
                            <td>{{ local_date($a->started_at, 'd M Y, h:i A') }}</td>
                            <td>{{ $a->mode === 'examined' ? __('Examined') : __('Practice') }}</td>
                            <td class="num">{{ $a->status === 'completed' ? num((float) $a->percentage).'%' : '-' }}</td>
                            <td>@if ($a->status === 'completed')<span class="{{ $a->passed ? 'os-pass' : 'os-fail' }}">{{ $a->passed ? __('Pass') : __('Not yet') }}</span>@else<span class="os-muted">{{ __('In progress') }}</span>@endif</td>
                            <td><a href="{{ $a->status === 'completed' ? route('student.osce.result', $a->code) : route('osce.run', $a->code) }}">{{ $a->status === 'completed' ? __('Result') : __('Resume') }}</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <aside class="os-cta">
        @if ($open)
            <h2>{{ __('You have a circuit in progress') }}</h2>
            <p>{{ __('The clock kept running while you were away. Resume to see where you are.') }}</p>
            <a href="{{ route('osce.run', $open->code) }}" class="btn btn-primary">{{ __('Resume circuit') }}</a>
        @elseif ($access === 'login')
            <h2>{{ __('Log in to start') }}</h2>
            <p>{{ __('Your attempts and results are saved to your account.') }}</p>
            <a href="{{ route('login') }}" class="btn btn-primary">{{ __('Log in') }}</a>
            <a href="{{ route('register') }}" class="btn btn-outline">{{ __('Create a free account') }}</a>
        @elseif ($access)
            <h2>{{ __('Not open for you yet') }}</h2>
            <p>{{ $access }}</p>
            @if ($exam->access === 'pro')<a href="{{ route('exampro.subscribe') }}" class="btn btn-primary">{{ __('See Smart Vision Pro') }}</a>@elseif ($exam->course)<a href="{{ route('courses.show', $exam->course->slug) }}" class="btn btn-outline">{{ __('See the course') }}</a>@endif
        @elseif (! $exam->isPractice())
            <h2>{{ __('Run by an examiner') }}</h2>
            <p>{{ __('An instructor starts this circuit for you and marks each station on a tablet. Your result appears under My OSCE results.') }}</p>
            <a href="{{ route('student.osce.results') }}" class="btn btn-outline">{{ __('My OSCE results') }}</a>
        @else
            <h2>{{ __('Ready to start?') }}</h2>
            <p>{{ __('Each station starts with :s seconds of reading time, then the station clock runs. Keep this screen open; it moves on by itself when the time ends.', ['s' => num($exam->readingSeconds())]) }}</p>
            <form method="POST" action="{{ route('osce.start', $exam->slug) }}" data-os-once>
                @csrf
                <button type="submit" class="btn btn-primary">{{ __('Start the circuit') }}</button>
            </form>
        @endif
    </aside>
</div>

</div></section>
@endsection
