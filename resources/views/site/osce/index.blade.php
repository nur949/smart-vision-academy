@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('OSCE practice circuits'))
@section('description', __('Practise the OSCE practical exam station by station: task card, reading time, a timed station and a marked checklist for nursing and midwifery students.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-osce.css') }}?v={{ filemtime(public_path('assets/site/mod-osce.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), 'OSCE' => null], 'title' => 'OSCE practice circuits', 'text' => setting('osce_intro', 'Practise the practical exam the way it is run: a task card, a reading minute, a timed station and a marked checklist. Do a circuit alone or with a friend as the examiner, and see which kind of station needs more work.')])
<section class="page-body os-page"><div class="container">

<ol class="os-flow" aria-label="{{ __('How a station runs') }}">
    <li><strong>{{ __('Read the task card') }}</strong><span>{{ __('A short reading time before each station. The clock has not started yet.') }}</span></li>
    <li><strong>{{ __('Do the station') }}</strong><span>{{ __('History, examination, a procedure or a conversation, against the station clock. A warning shows at one minute.') }}</span></li>
    <li><strong>{{ __('Mark the checklist') }}</strong><span>{{ __('Each item is done, partly done or not done. In examined circuits a staff examiner marks you.') }}</span></li>
    <li><strong>{{ __('Find the weak area') }}</strong><span>{{ __('Your score per station and per kind of station shows what to practise next.') }}</span></li>
</ol>

<div class="os-layout">
    <div>
        <h2 class="os-h2">{{ __('Circuits') }}</h2>
        <div class="os-list">
            @forelse ($exams as $exam)
                @php $mins = $minutes[$exam->id] ?? 0; @endphp
                <article class="os-row">
                    <div>
                        <h3><a href="{{ $exam->url() }}">{{ $exam->title }}</a></h3>
                        @if ($exam->description)<p>{{ \Illuminate\Support\Str::limit($exam->description, 220) }}</p>@endif
                        <div class="os-meta">
                            <span><b>{{ num($exam->stations_count) }}</b> {{ __('stations') }}</span>
                            <span><b>{{ num($mins) }}</b> {{ __('minutes of station time') }}</span>
                            <span class="os-tag {{ $exam->isPractice() ? '' : 'is-plain' }}">{{ $exam->isPractice() ? __('Practice') : __('Examined') }}</span>
                            @if ($exam->access === 'pro')<span class="os-tag is-plain">{{ __('Pro') }}</span>@elseif ($exam->access === 'course')<span class="os-tag is-plain">{{ $exam->course?->title ?? __('Course students') }}</span>@endif
                        </div>
                    </div>
                    <a href="{{ $exam->url() }}" class="btn btn-outline">{{ __('Open circuit') }}</a>
                </article>
            @empty
                <p class="os-empty">{{ __('No OSCE circuit is open yet. Practise single skills with the checklists in the meantime.') }}</p>
            @endforelse
        </div>
    </div>

    <aside class="os-aside">
        @if ($recent->isNotEmpty())
            <h2>{{ __('Your recent attempts') }}</h2>
            <ul>
                @foreach ($recent as $a)
                    <li>
                        <a href="{{ $a->status === 'in_progress' && $a->mode === 'practice' ? route('osce.run', $a->code) : route('student.osce.result', $a->code) }}">{{ $a->exam?->title }}</a>
                        @if ($a->status === 'completed')
                            <span class="{{ $a->passed ? 'os-pass' : 'os-fail' }}">{{ num((float) $a->percentage) }}%</span>
                        @else
                            <small class="os-muted">{{ __('In progress') }}</small>
                        @endif
                    </li>
                @endforeach
            </ul>
            <p><a href="{{ route('student.osce.results') }}">{{ __('All OSCE results') }}</a></p>
        @else
            <h2>{{ __('Practise one skill first') }}</h2>
            <p>{{ __('Every station comes from a skills checklist you can open, print and tick on its own.') }}</p>
        @endif
        <p><a href="{{ route('tools.clinical.show', 'osce') }}">{{ __('OSCE skills checklists') }}</a></p>
    </aside>
</div>

</div></section>
@endsection
