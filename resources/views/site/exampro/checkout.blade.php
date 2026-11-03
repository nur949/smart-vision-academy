@extends('layouts.site')
@section('body_class', 'pg-info')
@php $heading = $pack ? $pack->displayTitle() : __('Smart Vision Pro'); @endphp
@section('title', $heading)
@section('description', $pack ? \Illuminate\Support\Str::limit((string) $pack->description, 160) : __('Smart Vision Pro: every paid model test and the full Question Bank, from one low monthly price.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-exampro.css') }}?v={{ filemtime(public_path('assets/site/mod-exampro.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Exam System' => route('exampro.hub'), ($pack ? 'Test packs' : 'Subscription') => null], 'title' => $heading, 'text' => $pack ? 'Full mock tests in the real exam format, with a detailed report after each one.' : 'Every paid test and the full Question Bank, in one plan.'])
<section class="page-body"><div class="container">
<div class="ep-checkout">
    <div class="ep-checkout-main">
        @include('site.partials.errors')
        @if ($pack)
            @if ($pack->description)<p class="ep-lead">{{ $pack->description }}</p>@endif
            <h2 class="ep-sub">{{ __('Tests in this pack') }} <small class="muted">({{ num($exams->count()) }})</small></h2>
            @if ($exams->isEmpty())
                <p class="muted">{{ __('Tests are added to this pack as they are published. Buying now gives you each one the day it opens.') }}</p>
            @else
                <ol class="ep-list">
                    @foreach ($exams as $x)
                        <li>
                            <a href="{{ route('exams.show', $x->slug) }}">{{ $x->title }}</a>
                            <small>{{ __(':q questions, :m minutes', ['q' => num($x->questions_count), 'm' => num($x->duration_minutes)]) }}@if ($x->starts_at && $x->starts_at->isFuture()) · {{ __('Opens :d', ['d' => local_date($x->starts_at, 'd M')]) }}@endif</small>
                        </li>
                    @endforeach
                </ol>
            @endif
        @else
            <h2 class="ep-sub">{{ __('Choose your plan') }}</h2>
            <div class="ep-plans" role="radiogroup" aria-label="{{ __('Choose your plan') }}">
                @foreach ($plans as $p)
                    @php $perMonth = $p['price'] / $p['months']; $save = $p['months'] > 1 ? (int) round((1 - $perMonth / max(0.01, $plans[1]['price'])) * 100) : 0; @endphp
                    <a href="{{ route('exampro.subscribe', ['plan' => $p['months']]) }}" class="ep-plan {{ $plan['months'] === $p['months'] ? 'active' : '' }}" role="radio" aria-checked="{{ $plan['months'] === $p['months'] ? 'true' : 'false' }}">
                        <strong>{{ trans_choice(':n month|:n months', $p['months'], ['n' => num($p['months'])]) }}</strong>
                        <b>{{ money($p['price']) }}</b>
                        <small>{{ $p['months'] > 1 ? __(':amount per month', ['amount' => money(round($perMonth))]) : __(':n days', ['n' => num($p['days'])]) }}</small>
                        @if ($save > 0)<em>{{ __('Save :p%', ['p' => num($save)]) }}</em>@endif
                    </a>
                @endforeach
            </div>
            <h2 class="ep-sub">{{ __('What Pro opens') }}</h2>
            <ul class="ep-points">
                <li>{!! icon('check-circle') !!} {{ __('Every answer and explanation in the Question Bank, with no daily limit') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('Unlimited fast practice, mock tests and wrong-question revision') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('Timed past-paper exams with merit lists, and original PDF downloads') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('Every test marked Paid, now :n tests, plus new ones as they are added', ['n' => num($paidCount)]) }}</li>
                <li>{!! icon('check-circle') !!} {{ __('Full mock exams with negative marking and a time limit, like the real exam') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('A detailed report after each test: weak topics, time per question, percentile') }}</li>
                <li>{!! icon('check-circle') !!} {{ __('Renew early and the new days are added to the end') }}</li>
            </ul>
            @if ($current)<div class="alert alert-info">{{ __('Your subscription is active until :date.', ['date' => local_date($current->ends_at, 'd M Y, h:i A')]) }}</div>@endif
        @endif
    </div>

    <aside class="ep-checkout-side">
        <div class="ep-side-card">
            <div class="ep-price">@if ($pack && $pack->hasDiscount())<s>{{ money($pack->price) }}</s>@endif<b>{{ money($amount) }}</b><span>/ {{ __(':n days', ['n' => num($days)]) }}</span></div>
            @if ($owned)
                <div class="alert alert-ok">{{ __('You own this pack until :date.', ['date' => local_date($owned->expires_at, 'd M Y')]) }}</div>
                <a href="{{ route('student.exampro.packs') }}" class="btn btn-outline btn-block">{{ __('My test packs') }}</a>
            @elseif ($waiting)
                <div class="alert alert-warn">{{ __('We received your payment (:no) and are verifying it.', ['no' => $waiting->purchase_no]) }}</div>
            @elseif (! auth()->check())
                <p class="muted small">{{ __('Log in to buy. Your access is linked to your account.') }}</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('Log in') }}</a>
                <a href="{{ route('register') }}" class="btn btn-outline btn-block mt-1">{{ __('Create account') }}</a>
            @elseif ($methods->isEmpty() && $amount > 0)
                <div class="alert alert-warn">{{ __('Online payment details are not set up yet. Please call :phone.', ['phone' => setting('phone')]) }}</div>
            @else
                <form method="POST" action="{{ route('exampro.checkout') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="kind" value="{{ $pack ? 'pack' : 'subscription' }}">
                    @if ($pack)<input type="hidden" name="pack" value="{{ $pack->slug }}">@else<input type="hidden" name="plan" value="{{ $plan['months'] }}">@endif
                    @if ($amount > 0)@include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $amount])@endif
                    <button class="btn btn-primary btn-block mt-2">{{ $amount > 0 ? __('Pay :amount', ['amount' => money($amount)]) : __('Get it free') }}</button>
                    <p class="muted small mt-1">{{ __('Manual payments open within a few hours after we verify the transaction ID.') }}</p>
                </form>
            @endif
        </div>
    </aside>
</div>
</div></section>
@endsection
