@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Start exam: :t', ['t' => $paper->label()]))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Question Bank' => route('qb.hub'), $paper->label() => $paper->url(), 'Start exam' => null], 'title' => $paper->label(), 'text' => __('Timed exam with the original paper rules. Your marks join the ranking for this paper.')])

<section class="page-body">
    <div class="container cart-layout">
        <div>
            <div class="content-block">
                <h2>{{ __('Original exam rules') }}</h2>
                <div class="fact-grid qb-intro-facts">
                    <div class="fact"><small>{{ __('Questions') }}</small><strong>{{ num($count) }}</strong></div>
                    <div class="fact"><small>{{ __('Time') }}</small><strong>{{ __(':n minutes', ['n' => num($rules['minutes'])]) }}</strong></div>
                    <div class="fact"><small>{{ __('Total marks') }}</small><strong>{{ num($totalMarks) }}</strong></div>
                    <div class="fact"><small>{{ __('Negative mark') }}</small><strong>{{ $rules['negative_mark'] > 0 ? __(':n per wrong', ['n' => num($rules['negative_mark'])]) : __('None') }}</strong></div>
                    @if ($rules['pass_mark'] !== null)<div class="fact"><small>{{ __('Pass mark') }}</small><strong>{{ num($rules['pass_mark']) }}</strong></div>@endif
                    <div class="fact"><small>{{ __('Attempts') }}</small><strong>{{ num($rules['max_attempts']) }}</strong></div>
                </div>
            </div>

            <div class="content-block">
                <h2>{{ __('Before you start') }}</h2>
                <ul class="include-list">
                    <li>{!! icon('list') !!} {{ __('Questions appear in their original order, as in the real paper.') }}</li>
                    <li>{!! icon('timer') !!} {{ __('The timer starts when you press Start and does not pause. Answers are saved as you go.') }}</li>
                    <li>{!! icon('send') !!} {{ __('The test submits automatically when time is up.') }}</li>
                    <li>{!! icon('trophy') !!} {{ __('Ranking: final marks, then fewer wrong answers, then shorter time.') }}</li>
                </ul>
                <p class="small muted">{{ __('These are the original exam rules set for this paper. Custom practice, with your own time and question count, is separate and does not affect this ranking.') }}</p>
            </div>
        </div>

        <aside class="summary-card">
            @if ($open)
                <h3>{{ __('You have a test in progress') }}</h3>
                <p class="muted small">{{ __('Time keeps running. Continue now.') }}</p>
                <a href="{{ route('exams.take', $open->token) }}" class="btn btn-accent btn-block btn-lg">{{ __('Continue test') }} {!! icon('arrow-right') !!}</a>
            @elseif (auth()->check() && $attemptsLeft <= 0)
                <h3>{{ __('No attempts left') }}</h3>
                <p class="muted small">{{ __('You have used all attempts for this test.') }}</p>
                <a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="btn btn-outline btn-block">{{ __('Practice this paper') }}</a>
            @else
                <h3>{{ __('Ready?') }}</h3>
                <form method="POST" action="{{ route('qb.paper.start', $paper->slug) }}">
                    @csrf
                    @include('site.partials.errors')
                    @guest
                        <div class="field"><label for="guest_name">{{ __('Your name') }}</label><input class="input" id="guest_name" name="guest_name" value="{{ old('guest_name') }}" maxlength="120" autocomplete="name"></div>
                        <div class="field"><label for="guest_phone">{{ __('Mobile number') }}</label><input class="input" id="guest_phone" name="guest_phone" value="{{ old('guest_phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint">{{ __('Used to find your result and merit later.') }}</div></div>
                        <p class="small muted">{{ __('Or') }} <a href="{{ route('login') }}">{{ __('log in') }}</a> {{ __('to save it to your dashboard.') }}</p>
                    @endguest
                    <button class="btn btn-accent btn-block btn-lg">{!! icon('play') !!} {{ __('Start exam') }}</button>
                    @auth<p class="small muted center mt-1 mb-0">{{ $attemptsLeft === 1 ? __(':n attempt left', ['n' => num($attemptsLeft)]) : __(':n attempts left', ['n' => num($attemptsLeft)]) }}</p>@endauth
                </form>
            @endif
            <a href="{{ $paper->url() }}" class="link-arrow mt-2" style="display:inline-flex">{{ __('Back to the paper') }} {!! icon('arrow-right') !!}</a>
        </aside>
    </div>
</section>
@endsection
