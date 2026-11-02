@extends('layouts.student')
@section('title', __('My study planner'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-toolstudy.css') }}?v={{ filemtime(public_path('assets/site/mod-toolstudy.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div><small>{{ local_date($start, 'd M') }} - {{ local_date($end, 'd M Y') }}</small><h1>{{ __('My study planner') }}</h1></div>
    <div class="ld-head-actions">
        <a href="{{ route('tools.study.pomodoro') }}" class="tbtn tbtn-ghostdark">{!! icon('timer') !!} {{ __('Pomodoro timer') }}</a>
        @if (Route::has('student.streak'))<a href="{{ route('student.streak') }}" class="tbtn tbtn-ghostdark">{!! icon('zap') !!} {{ __('Study streak') }}</a>@endif
    </div>
</div>

<nav class="ts-weeknav" aria-label="{{ __('Week') }}">
    <a href="{{ route('student.planner', ['week' => $start->copy()->subWeek()->toDateString()]) }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('chevron-left') !!} {{ __('Previous week') }}</a>
    @unless ($days->contains(fn ($d) => $d->isToday()))<a href="{{ route('student.planner') }}" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('This week') }}</a>@endunless
    <a href="{{ route('student.planner', ['week' => $start->copy()->addWeek()->toDateString()]) }}" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Next week') }} {!! icon('chevron-right') !!}</a>
</nav>

<div class="ts-sumrow">
    <div><b>{{ num($doneCount) }}/{{ num($total) }}</b><span>{{ __('topics done') }}</span></div>
    <div><b>{{ num(intdiv($doneMinutes, 60)) }}{{ __('h') }} {{ num($doneMinutes % 60) }}{{ __('m') }}</b><span>{{ __('of :h h :m m planned', ['h' => num(intdiv($planned, 60)), 'm' => num($planned % 60)]) }}</span></div>
</div>

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Add a topic') }}</h2></div>
    <form method="POST" action="{{ route('student.planner.store') }}" class="ts-planform">
        @csrf
        <div class="field ts-pf-title">
            <label for="pl-title">{{ __('Topic') }}</label>
            <input id="pl-title" name="title" class="input @error('title') is-invalid @enderror" maxlength="160" required value="{{ old('title') }}" placeholder="{{ __('For example: Cardiac cycle and ECG basics') }}">
            @error('title')<small class="ts-err">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="pl-date">{{ __('Day') }}</label>
            <select id="pl-date" name="date" class="select @error('date') is-invalid @enderror">
                @foreach ($days as $d)<option value="{{ $d->toDateString() }}" @selected(old('date', today()->between($start, $end) ? today()->toDateString() : $start->toDateString()) === $d->toDateString())>{{ local_date($d, 'l, d M') }}</option>@endforeach
            </select>
            @error('date')<small class="ts-err">{{ $message }}</small>@enderror
        </div>
        <div class="field">
            <label for="pl-subject">{{ __('Subject') }}</label>
            <select id="pl-subject" name="subject_id" class="select @error('subject_id') is-invalid @enderror">
                <option value="">{{ __('Any') }}</option>
                @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((string) old('subject_id') === (string) $s->id)>{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="pl-min">{{ __('Minutes') }}</label>
            <input id="pl-min" name="minutes" type="number" inputmode="numeric" min="5" max="720" step="5" class="input @error('minutes') is-invalid @enderror" value="{{ old('minutes', 45) }}">
            @error('minutes')<small class="ts-err">{{ $message }}</small>@enderror
        </div>
        <button class="tbtn tbtn-red ts-pf-btn">{!! icon('plus') !!} {{ __('Add') }}</button>
    </form>
</section>

<div class="ts-week">
    @foreach ($days as $d)
        @php $list = $byDay[$d->toDateString()] ?? collect(); @endphp
        <section class="ts-day {{ $d->isToday() ? 'is-today' : '' }}">
            <header>
                <h3>{{ local_date($d, 'l') }} <small>{{ local_date($d, 'd M') }}</small></h3>
                @if ($d->isToday())<span class="ts-tag">{{ __('Today') }}</span>@endif
                @if ($list->sum('minutes'))<span class="ts-plan-min">{{ __(':n min', ['n' => num($list->sum('minutes'))]) }}</span>@endif
            </header>
            @forelse ($list as $p)
                <div class="ts-plan-row {{ $p->done ? 'is-done' : '' }}">
                    <form method="POST" action="{{ route('student.planner.toggle', $p) }}">
                        @csrf @method('PATCH')
                        <button class="ts-plan-check" aria-label="{{ $p->done ? __('Mark as not done') : __('Mark as done') }}" aria-pressed="{{ $p->done ? 'true' : 'false' }}">@if ($p->done){!! icon('check') !!}@endif</button>
                    </form>
                    <span class="ts-plan-title">{{ $p->title }}@if ($p->subject)<small>{{ $p->subject->label() }}</small>@endif</span>
                    @if ($p->minutes)<span class="ts-plan-min">{{ __(':n min', ['n' => num($p->minutes)]) }}</span>@endif
                    <form method="POST" action="{{ route('student.planner.destroy', $p) }}" data-confirm="{{ __('Remove this topic from your plan?') }}">
                        @csrf @method('DELETE')
                        <button class="ts-plan-del" aria-label="{{ __('Remove') }}">{!! icon('trash') !!}</button>
                    </form>
                </div>
            @empty
                <p class="ts-day-empty">{{ __('Nothing planned.') }}</p>
            @endforelse
        </section>
    @endforeach
</div>
@endsection
