@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Weekly leaderboard'))
@section('description', __('Top students of the week from Smart Vision Academy model tests, ranked by average score.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Weekly leaderboard' => null], 'title' => 'Weekly leaderboard', 'text' => 'Top students of the week from model tests. Your best attempt on each test counts once.'])
<section class="page-body"><div class="container">
@php $weekEnd = $week->copy()->addDays(6); @endphp

<form method="GET" action="{{ route('engage.leaderboard') }}" class="eg-lb-bar">
    <label>{{ __('Week') }}
        <select name="week" class="select">
            @foreach ($weeks as $i => $w)
                <option value="{{ $w->toDateString() }}" @selected($w->equalTo($week))>{{ $i === 0 ? __('This week') : local_date($w, 'd M').' - '.local_date($w->copy()->addDays(6), 'd M Y') }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('Exam type') }}
        <select name="type" class="select">
            <option value="">{{ __('All exams') }}</option>
            @foreach ($categories ?? \App\Services\Leaderboard::categories() as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ __($l) }}</option>@endforeach
        </select>
    </label>
    @if ($courses->isNotEmpty())
        <label>{{ __('Course') }}
            <select name="course" class="select">
                <option value="">{{ __('All courses') }}</option>
                @foreach ($courses as $c)<option value="{{ $c->id }}" @selected($courseId === $c->id)>{{ $c->title }}</option>@endforeach
            </select>
        </label>
    @endif
    <button class="btn btn-primary">{!! icon('filter') !!} {{ __('Show') }}</button>
</form>

@if ($mine)
    <div class="eg-card eg-mine">
        <span>{{ __('Your rank') }}</span>
        <strong>#{{ num($mine['rank']) }} <span class="eg-muted">/ {{ num($participants) }}</span></strong>
        <span class="eg-muted">{{ __('Average :p%', ['p' => num(round($mine['score'], 1))]) }} · {{ __(':n tests', ['n' => num($mine['tests'])]) }}</span>
    </div>
@elseif (auth()->check() && $isCurrent)
    <div class="eg-card eg-mine">
        <span>{{ __('You are not on this week\'s board yet. Take a model test to get ranked.') }}</span>
        <a href="{{ route('exams.index') }}" class="btn btn-sm btn-primary">{{ __('Free model tests') }}</a>
    </div>
@endif

<div class="eg-lb-head">
    <h2>{{ $isCurrent ? __('This week') : __('Week of :d', ['d' => local_date($week, 'd M Y')]) }}</h2>
    <span class="eg-muted">{{ local_date($week, 'd M') }} - {{ local_date($weekEnd, 'd M Y') }} · {{ __(':n students ranked', ['n' => num($participants)]) }}</span>
</div>

@if ($top)
    <div class="eg-table-wrap">
        <table class="eg-table">
            <thead><tr><th scope="col">{{ __('Rank') }}</th><th scope="col">{{ __('Student') }}</th><th scope="col" class="num">{{ __('Average score') }}</th><th scope="col" class="num">{{ __('Tests') }}</th><th scope="col" class="num">{{ __('Time') }}</th></tr></thead>
            <tbody>
                @foreach ($top as $row)
                    @php $u = $users[$row['user_id']] ?? null; $name = \App\Services\Leaderboard::displayName($u?->name); @endphp
                    <tr class="{{ auth()->id() === $row['user_id'] ? 'me' : '' }}">
                        <td class="eg-rank {{ $row['rank'] <= 3 ? 'top' : '' }}">#{{ num($row['rank']) }}</td>
                        <td><span class="eg-who"><span class="eg-av" aria-hidden="true">@if ($u?->avatar)<img src="{{ media($u->avatar) }}" alt="" loading="lazy" width="34" height="34">@else{{ initials($name) }}@endif</span><span>{{ $name }}</span></span></td>
                        <td class="num">{{ num(round($row['score'], 1)) }}%</td>
                        <td class="num">{{ num($row['tests']) }}</td>
                        <td class="num">{{ num(intdiv($row['seconds'], 60)) }} {{ __('min') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="eg-muted eg-note">{{ __('Ranked by average score. Equal scores are ranked by shorter total time. Only published results count. Updated every 10 minutes.') }}</p>
@else
    <div class="empty">{!! icon('trophy') !!}<h3>{{ __('No ranked results for this week yet') }}</h3><p>{{ __('Results appear here once model tests are marked and published.') }}</p><a href="{{ route('exams.index') }}" class="btn btn-primary">{{ __('Take a model test') }}</a></div>
@endif
</div></section>
@endsection
