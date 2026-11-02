@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Live class schedule'))
@section('description', __('Upcoming live classes at Smart Vision Academy, day by day: course, topic and start time.'))

@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-core.css') }}?v={{ filemtime(public_path('assets/site/mod-core.css')) }}">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Class schedule' => null], 'title' => 'Live class *schedule*', 'text' => 'Every live class this week. Enrolled students join from their dashboard.'])

<section class="page-body">
    <div class="container">
        <div class="cs-bar">
            <div class="cs-week">
                <a href="{{ route('guide.schedule', array_filter(['week' => $offset - 1, 'course' => $courseId])) }}" class="btn btn-outline btn-sm" aria-label="{{ __('Previous week') }}">{!! icon('chevron-left') !!}</a>
                <strong>{{ local_date($start, 'd M') }} - {{ local_date($end->subDay(), 'd M Y') }}</strong>
                <a href="{{ route('guide.schedule', array_filter(['week' => $offset + 1, 'course' => $courseId])) }}" class="btn btn-outline btn-sm" aria-label="{{ __('Next week') }}">{!! icon('chevron-right') !!}</a>
                @if ($offset !== 0)<a href="{{ route('guide.schedule', array_filter(['course' => $courseId])) }}" class="cs-today">{{ __('This week') }}</a>@endif
            </div>
            @if ($courses->isNotEmpty())
                <form method="GET" class="cs-filter">
                    @if ($offset)<input type="hidden" name="week" value="{{ $offset }}">@endif
                    <select name="course" class="select" data-autosubmit aria-label="{{ __('Course') }}">
                        <option value="">{{ __('All courses') }}</option>
                        @foreach ($courses as $c)<option value="{{ $c->id }}" @selected($courseId === $c->id)>{{ $c->label() }}</option>@endforeach
                    </select>
                </form>
            @endif
        </div>

        <div class="cs-grid">
            @foreach ($days as $day)
                @php $isToday = $day['date']->isSameDay(now('Asia/Dhaka')); @endphp
                <section class="cs-day {{ $isToday ? 'is-today' : '' }} {{ $day['classes']->isEmpty() ? 'is-empty' : '' }}" aria-label="{{ local_date($day['date'], 'l, d M') }}">
                    <h2><span>{{ local_date($day['date'], 'l') }}</span><b>{{ local_date($day['date'], 'd M') }}</b>@if ($isToday)<em>{{ __('Today') }}</em>@endif</h2>
                    @forelse ($day['classes'] as $l)
                        <a href="{{ route('courses.show', $l->module->course->slug) }}" class="cs-class">
                            <time datetime="{{ $l->live_at->toIso8601String() }}">{{ local_date($l->live_at, 'h:i A') }}@if ($l->duration_minutes)<small>{{ __(':n min', ['n' => num($l->duration_minutes)]) }}</small>@endif</time>
                            <strong>{{ $l->title }}</strong>
                            <span>{{ $l->module->course->label() }}</span>
                        </a>
                    @empty
                        <p class="cs-none">{{ __('No live class') }}</p>
                    @endforelse
                </section>
            @endforeach
        </div>

        @if ($classes->isEmpty())
            <div class="empty mt-4">{!! icon('calendar') !!}<h3>{{ __('No live classes this week') }}</h3><p>{{ __('Check next week, or see the courses that are taking admission now.') }} <a href="{{ route('courses.index') }}">{{ __('All courses') }}</a></p></div>
        @endif

        <p class="cs-note">{!! icon('lock') !!} {{ __('Class links are shared with enrolled students only, on their dashboard.') }} @auth<a href="{{ route('student.classes') }}">{{ __('My classes') }}</a>@else<a href="{{ route('login') }}">{{ __('Log in') }}</a>@endauth</p>
    </div>
</section>
@endsection
