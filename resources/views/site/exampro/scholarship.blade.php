@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Scholarship Test'))
@section('description', __('Sit the free scholarship test before admission and get up to :p% off your course fee.', ['p' => $cap]))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), 'Scholarship Test' => null], 'title' => 'Scholarship Test', 'text' => 'Sit a free test before admission. A good score takes money off your course fee.'])
<section class="page-body"><div class="container">
<div class="ep-checkout">
    <div class="ep-checkout-main">
        <h2 class="ep-sub">{{ __('How it works') }}</h2>
        <ol class="ep-steps">
            <li><b>{{ num(1) }}</b><span>{{ __('Log in and sit the scholarship test when it is open. It is free.') }}</span></li>
            <li><b>{{ num(2) }}</b><span>{{ __('Your score sets your waiver. You get a scholarship code in your account.') }}</span></li>
            <li><b>{{ num(3) }}</b><span>{{ __('Apply for any course within :n days. The waiver is taken off the fee automatically.', ['n' => num($days)]) }}</span></li>
        </ol>

        <h2 class="ep-sub">{{ __('Score and waiver') }}</h2>
        <div class="table-wrap">
            <table class="table ep-table">
                <thead><tr><th>{{ __('Your score') }}</th><th class="num">{{ __('Fee waiver') }}</th></tr></thead>
                <tbody>
                    @forelse ($bands as $min => $percent)
                        <tr><td>{{ __(':n% or more', ['n' => num($min)]) }}</td><td class="num"><b>{{ num($percent) }}%</b></td></tr>
                    @empty
                        <tr><td colspan="2" class="muted">{{ __('Waiver bands will be announced with the test.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="muted small">{{ __('One scholarship per admission. Combined with other offers, the total discount never goes above :p% of the listed fee.', ['p' => num($cap)]) }}</p>

        <h2 class="ep-sub">{{ __('Upcoming scholarship tests') }}</h2>
        @if ($exams->isEmpty())
            <div class="empty">{!! icon('calendar') !!}<h3>{{ __('No scholarship test is scheduled right now') }}</h3><p class="muted">{{ __('The next date is posted here and in notices.') }}</p></div>
        @else
            <div class="test-grid">@foreach ($exams as $exam)@include('site.partials.test-card', ['exam' => $exam])@endforeach</div>
        @endif
    </div>

    <aside class="ep-checkout-side">
        <div class="ep-side-card">
            <h3>{{ __('My scholarships') }}</h3>
            @auth
                @forelse ($awards as $aw)
                    <div class="ep-award">
                        <div><b>{{ num($aw->percent) }}%</b> <code>{{ $aw->code }}</code></div>
                        <small class="muted">{{ __($aw->statusLabel()) }}@if ($aw->isUsable() && $aw->expires_at) · {{ __('until :d', ['d' => local_date($aw->expires_at, 'd M Y')]) }}@endif</small>
                    </div>
                @empty
                    <p class="muted small">{{ __('Sit a scholarship test to earn one.') }}</p>
                @endforelse
                @if ($awards->contains(fn ($a) => $a->isUsable()))<a href="{{ route('courses.index') }}" class="btn btn-primary btn-sm btn-block mt-1">{{ __('Choose a course') }}</a>@endif
            @else
                <p class="muted small">{{ __('Log in to sit the test and keep your scholarship code.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm btn-block">{{ __('Log in') }}</a>
            @endauth
        </div>
    </aside>
</div>
</div></section>
@endsection
