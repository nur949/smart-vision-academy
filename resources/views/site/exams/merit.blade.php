@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Leaderboard: :t', ['t' => $exam->title]))

@php $top = $rows->take(3)->values(); $order = [1, 0, 2]; @endphp

@section('content')
<section class="tr-hero lb-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('exams.index') }}">{{ __('Model tests') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('exams.show', $exam->slug) }}">{{ $exam->title }}</a></nav>
        <h1>{{ __('Leaderboard') }}</h1>
        <p>{{ $exam->title }}</p>
        <div class="lb-chips">
            <span>{!! icon('users') !!} {{ __(':n candidates', ['n' => num($stats['count'])]) }}</span>
            <span>{!! icon('trophy') !!} {{ __('Highest :m', ['m' => num((float) $stats['top'])]) }}@if ($stats['total']) / {{ num((float) $stats['total']) }}@endif</span>
            <span>{!! icon('bar-chart') !!} {{ __('Average :m', ['m' => num((float) $stats['avg'])]) }}</span>
        </div>

        @if ($top->isNotEmpty() && ! $branchId)
            <div class="lb-podium">
                @foreach ($order as $k)
                    @if ($r = $top->get($k))
                        <div class="lb-step p{{ $r->merit_position }} {{ in_array($r->attempt_code, $mine, true) ? 'me' : '' }}">
                            <span class="av">{{ initials($r->candidateName()) }}<b>{{ num($r->merit_position) }}</b></span>
                            <strong>{{ $r->candidateName() }}</strong>
                            <small>{{ num((float) $r->final_marks) }} · {{ $r->durationLabel() }}</small>
                            <span class="block">{{ num($r->merit_position) }}</span>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="tr-body">
    <div class="container">
        @if ($branches->isNotEmpty())
            <form method="GET" class="lb-filter" style="margin-bottom:16px">
                <label for="branch" class="muted">{{ __('Branch') }}</label>
                <select name="branch" id="branch" class="select" data-autosubmit>
                    <option value="">{{ __('All branches') }}</option>
                    @foreach ($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->label() }}</option>@endforeach
                </select>
                @if ($branchId)<a href="{{ route('exams.merit', $exam->slug) }}" class="muted">{{ __('Clear') }}</a>@endif
            </form>
        @endif
        <div class="lb-table-wrap">
            <table class="lb-table">
                <thead><tr><th>{{ __('Rank') }}</th><th>{{ __('Candidate') }}</th><th class="hide-sm">{{ __('Branch') }}</th><th>{{ __('Marks') }}</th><th class="hide-sm">{{ __('Correct') }}</th><th class="hide-sm">{{ __('Wrong') }}</th><th>{{ __('Time') }}</th></tr></thead>
                <tbody>
                @forelse ($rows as $r)
                    <tr class="{{ in_array($r->attempt_code, $mine, true) ? 'me' : '' }}">
                        <td><span class="lb-rank {{ $r->merit_position <= 3 ? 'm'.$r->merit_position : '' }}">{{ num($r->merit_position) }}</span></td>
                        <td><strong>{{ $r->candidateName() }}</strong>@if (in_array($r->attempt_code, $mine, true)) <em class="lb-you">{{ __('You') }}</em>@endif @if ($r->user?->institution)<small>{{ $r->user->institution }}</small>@endif</td>
                        <td class="hide-sm">{{ $r->user?->branch?->label() ?? '-' }}</td>
                        <td><strong>{{ num((float) $r->final_marks) }}</strong> <span class="muted">/ {{ num((float) $r->total_marks) }}</span>@if ($r->is_paper) <em class="muted">({{ __('paper') }})</em>@endif</td>
                        <td class="hide-sm">{{ num($r->correct) }}</td>
                        <td class="hide-sm">{{ num($r->wrong) }}</td>
                        <td class="nowrap">{{ $r->durationLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="lb-empty">{{ __('No ranked candidates yet.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <p class="lb-note">{{ __('Ranked by marks. Equal marks are ranked by fewer wrong answers, then by shorter time.') }}</p>
        <div class="lb-act"><a href="{{ route('exams.lookup') }}" class="tbtn tbtn-ghostdark">{{ __('Find my result') }}</a> <a href="{{ route('exams.index') }}" class="tbtn tbtn-red">{{ __('More tests') }}</a></div>
    </div>
</section>
@endsection
