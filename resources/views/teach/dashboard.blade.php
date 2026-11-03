@extends('teach.layout')
@section('title', __('Dashboard'))
@section('pretitle', __('Welcome back, :name', ['name' => auth()->user()->name]))
@section('actions')
    <a href="{{ route('teach.live') }}" class="btn btn-primary">{!! icon('live') !!} {{ __('Schedule a class') }}</a>
@endsection

@section('content')
@php
    $kpi = [
        [__('My courses'), num($stats['courses']), 'book-open', route('teach.courses.index'), ''],
        [__('Active students'), num($stats['students']), 'users', route('teach.students'), 'blue'],
        [__('Questions waiting for you'), num($stats['doubts']), 'message', route('teach.doubts'), $stats['doubts'] ? 'orange' : ''],
        [__('My rating'), $stats['rating'] !== null ? num($stats['rating']).' / '.num(5) : '-', 'star', route('teach.courses.index'), 'navy'],
    ];
@endphp
<div class="row row-cards mb-3">
    @foreach ($kpi as [$label, $value, $ic, $url, $tone])
        <div class="col-6 col-xl-3">
            <a href="{{ $url }}" class="card card-link stat-card text-reset">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="stat-icon {{ $tone }}">{!! icon($ic, 'icon icon-lg') !!}</span>
                    <div>
                        <div class="kpi-value">{{ $value }}</div>
                        <div class="text-secondary small">{{ $label }}</div>
                    </div>
                </div>
            </a>
        </div>
    @endforeach
</div>

@if ($stats['pending'])
    <div class="alert alert-info">{{ __(':n of your lessons are waiting for the academy to approve them.', ['n' => num($stats['pending'])]) }}</div>
@endif

<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __("Today's classes") }}</h3></div>
            @if ($today->isEmpty())
                <div class="card-body text-secondary">{{ __('No live class today.') }} <a href="{{ route('teach.live') }}">{{ __('Schedule one') }}</a></div>
            @else
                <ul class="t-list">
                    @foreach ($today as $l)
                        <li>
                            <div class="t-when"><b>{{ local_date($l->live_at, 'h:i') }}</b><small>{{ local_date($l->live_at, 'A') }}</small></div>
                            <div class="t-main"><strong>{{ $l->title }}</strong><small>{{ $l->module?->course?->title }}</small></div>
                            <div class="t-act">
                                @unless ($l->isApproved())<span class="badge bg-yellow-lt">{{ __('Waiting for approval') }}</span>@endunless
                                @if ($l->live_url)<a href="{{ $l->live_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{!! icon('video') !!} {{ __('Start class') }}</a>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Next 7 days') }}</h3>
                <div class="card-actions"><a href="{{ route('teach.live') }}" class="btn btn-sm btn-outline-secondary">{{ __('All classes') }}</a></div>
            </div>
            @if ($upcoming->isEmpty())
                <div class="card-body text-secondary">{{ __('Nothing scheduled yet.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($upcoming as $l)
                        <li>
                            <div class="t-when"><b>{{ local_date($l->live_at, 'd') }}</b><small>{{ local_date($l->live_at, 'M') }}</small></div>
                            <div class="t-main"><strong>{{ $l->title }}</strong><small>{{ $l->module?->course?->title }} · {{ local_date($l->live_at, 'l, h:i A') }}</small></div>
                            @unless ($l->isApproved())<div class="t-act"><span class="badge bg-yellow-lt">{{ __('Waiting for approval') }}</span></div>@endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('My courses') }}</h3>
                @if ($courses->count() > 8)<div class="card-actions"><a href="{{ route('teach.courses.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('All courses') }} ({{ num($courses->count()) }})</a></div>@endif
            </div>
            <div class="table-responsive">
            <table class="table card-table table-vcenter">
                <thead><tr><th>{{ __('Course') }}</th><th class="text-end">{{ __('Students') }}</th><th class="text-end">{{ __('Rating') }}</th><th class="text-end">{{ __('Reviews') }}</th></tr></thead>
                <tbody>
                @forelse ($courses->sortByDesc('students_count')->take(8) as $c)
                    <tr>
                        <td><a href="{{ route('teach.courses.show', $c) }}" class="text-reset fw-medium">{{ $c->title }}</a></td>
                        <td class="text-end">{{ num($c->students_count) }}</td>
                        <td class="text-end">{{ $c->reviews_avg_rating ? num(round($c->reviews_avg_rating, 1)) : '-' }}</td>
                        <td class="text-end">{{ num($c->reviews_count) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-4">{{ __('No course is assigned to you yet. The academy office assigns courses.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Falling behind') }}</h3>
                <div class="card-actions"><a href="{{ route('teach.students', ['show' => 'behind']) }}" class="btn btn-sm btn-outline-secondary">{{ __('See all') }}</a></div>
            </div>
            @if ($behind->isEmpty())
                <div class="card-body text-secondary">{{ __('Everyone is keeping up.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($behind as $r)
                        <li>
                            <div class="t-main"><strong>{{ $r['name'] }}</strong><small>{{ $r['course'] }} · {{ $r['last_at'] ? __('last seen :d', ['d' => local_date($r['last_at'], 'd M')]) : __('not started') }}</small></div>
                            <div class="t-progress is-low"><span class="bar"><span style="width:{{ $r['percent'] }}%"></span></span><b>{{ num($r['percent']) }}%</b></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Recently active') }}</h3></div>
            @if ($active->isEmpty())
                <div class="card-body text-secondary">{{ __('No student activity this week.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($active as $r)
                        <li>
                            <div class="t-main"><strong>{{ $r['name'] }}</strong><small>{{ $r['course'] }} · {{ dhaka_time($r['last_at'], 'd M, h:i A') }}</small></div>
                            <div class="t-progress"><span class="bar"><span style="width:{{ $r['percent'] }}%"></span></span><b>{{ num($r['percent']) }}%</b></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
