@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Nursing exam calendar'))
@section('description', __('BNMC, BPSC and DGNM nursing exam dates and application deadlines in one calendar, taken from official circulars.'))
@include('site.content.partials.assets', ['js' => true])
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam calendar' => null], 'title' => 'Nursing exam calendar', 'text' => 'Exam dates and application deadlines from official circulars.'])
<section class="page-body"><div class="container" x-data="examCal">
    <div class="ct-toolbar">
        <div class="blog-bar">
            <a href="{{ route('examcal.index', array_filter(['month' => request('month')])) }}" class="{{ $authority ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach (\App\Models\ExamEvent::AUTHORITIES as $k => $l)<a href="{{ route('examcal.index', array_filter(['authority' => $k, 'month' => request('month')])) }}" class="{{ $authority === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
        </div>
        <div class="ct-switch" role="group" aria-label="{{ __('View') }}">
            <button type="button" class="ct-switch-btn" :class="gridClass" :aria-pressed="isGrid" @click="showGrid">{!! icon('grid') !!} {{ __('Calendar') }}</button>
            <button type="button" class="ct-switch-btn" :class="listClass" :aria-pressed="isList" @click="showList">{!! icon('list') !!} {{ __('List') }}</button>
        </div>
    </div>

    <div x-show="isGrid">
        <div class="ct-cal-head">
            <a href="{{ route('examcal.index', array_filter(['month' => $prev, 'authority' => $authority])) }}" class="btn btn-outline btn-sm" rel="nofollow" aria-label="{{ __('Previous month') }}">{!! icon('chevron-left') !!}</a>
            <h2>{{ local_date($month, 'F Y') }}</h2>
            <a href="{{ route('examcal.index', array_filter(['month' => $next, 'authority' => $authority])) }}" class="btn btn-outline btn-sm" rel="nofollow" aria-label="{{ __('Next month') }}">{!! icon('chevron-right') !!}</a>
        </div>
        <div class="ct-cal" role="grid" aria-label="{{ local_date($month, 'F Y') }}">
            @foreach (['Sat', 'Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri'] as $wd)<div class="ct-cal-wd" role="columnheader">{{ __($wd) }}</div>@endforeach
            @foreach ($days as $day)
                <div class="ct-cal-day {{ $day['in_month'] ? '' : 'is-out' }} {{ $day['today'] ? 'is-today' : '' }} {{ $day['exams']->isNotEmpty() ? 'has-exam' : '' }}" role="gridcell">
                    <span class="ct-cal-n">{{ num($day['date']->day) }}</span>
                    @foreach ($day['exams'] as $e)<span class="ct-cal-ev ct-st-{{ $e->status }}" title="{{ $e->title }}">{{ \Illuminate\Support\Str::limit($e->title, 40) }}</span>@endforeach
                    @foreach ($day['deadlines'] as $e)<span class="ct-cal-ev is-deadline" title="{{ __('Apply by') }}: {{ $e->title }}">{{ __('Deadline') }}: {{ \Illuminate\Support\Str::limit($e->title, 30) }}</span>@endforeach
                </div>
            @endforeach
        </div>
        <p class="ct-legend muted small"><span class="ct-dot"></span> {{ __('Exam day') }} <span class="ct-dot is-deadline"></span> {{ __('Application deadline') }}</p>

        @php $monthList = collect($days)->filter(fn ($d) => $d['in_month'])->flatMap(fn ($d) => $d['exams']->merge($d['deadlines']))->unique('id')->sortBy('exam_date'); @endphp
        <h2 class="ct-sub">{{ __('This month') }}</h2>
        <div class="ct-events">
            @forelse ($monthList as $event)
                @include('site.content.exam-calendar.event', ['event' => $event])
            @empty
                <div class="empty">{!! icon('calendar') !!}<h3>{{ __('No exam dates this month') }}</h3><p>{{ __('We add dates only after the official circular is out.') }}</p></div>
            @endforelse
        </div>
    </div>

    <div x-show="isList" x-cloak>
        <div class="ct-events">
            @forelse ($list as $event)
                @include('site.content.exam-calendar.event', ['event' => $event])
            @empty
                <div class="empty">{!! icon('calendar') !!}<h3>{{ __('No upcoming exam dates yet') }}</h3><p>{{ __('We add dates only after the official circular is out.') }}</p><a href="{{ route('govnotice.index') }}" class="btn btn-outline btn-sm">{{ __('See government notices') }}</a></div>
            @endforelse
        </div>
    </div>

    <p class="ct-disclaimer muted small">{!! icon('alert') !!} {{ __('Dates can change. Always confirm with the official circular before you apply or travel.') }}</p>
</div></section>
@endsection
