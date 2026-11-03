@extends('layouts.student')
@section('title', __('Start exam: :t', ['t' => $paper->label()]))
@section('robots', 'noindex')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'papers'])

<nav class="qx-crumbs" aria-label="{{ __('Breadcrumb') }}">
    <a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<a href="{{ $paper->url() }}">{{ $paper->label() }}</a>{!! icon('chevron-right') !!}<span>{{ __('Start exam') }}</span>
</nav>

<div class="qx-paper">
    <div class="qx-paper-main">
        <section class="qx-intro">
            <div class="qx-intro-top">
                <div>
                    <h1>{{ $paper->label() }}</h1>
                    @if ($line = $paper->institutionLine())<p>{!! icon('building') !!} {{ $line }}</p>@endif
                </div>
                <span class="qx-tag">{{ __(\App\Models\Paper::ACCESS[$paper->access] ?? 'Free') }}</span>
            </div>
            <dl class="qx-stat5">
                <div><span>{!! icon('help') !!}</span><dt>{{ __('Ques.') }}</dt><dd>{{ num($count) }}</dd></div>
                <div><span>{!! icon('clock') !!}</span><dt>{{ __('Mins') }}</dt><dd>{{ num($rules['minutes']) }}</dd></div>
                <div><span>{!! icon('bar-chart') !!}</span><dt>{{ __('Marks') }}</dt><dd>{{ num($totalMarks) }}</dd></div>
                <div><span>{!! icon('target') !!}</span><dt>{{ __('Pass') }}</dt><dd>{{ $rules['pass_mark'] !== null ? num($rules['pass_mark']) : '-' }}</dd></div>
                <div><span>{!! icon('alert') !!}</span><dt>{{ __('Neg.') }}</dt><dd>{{ $rules['negative_mark'] > 0 ? num($rules['negative_mark']) : num(0) }}</dd></div>
            </dl>

            @if ($proLocked && ! $open)
                <div class="qx-intro-act">
                    <a href="{{ $paper->url() }}" class="btn btn-outline">{{ __('View questions') }} {!! icon('eye') !!}</a>
                    <a href="{{ auth()->check() ? route('exampro.subscribe') : route('login') }}" class="btn btn-primary">{!! icon('star') !!} {{ auth()->check() ? __('Get Pro to start') : __('Log in') }}</a>
                </div>
                <p class="qx-intro-note">{{ __('Timed past-paper exams with merit lists are part of Smart Vision Pro.') }}</p>
            @elseif ($open)
                <div class="qx-intro-act">
                    <a href="{{ $paper->url() }}" class="btn btn-outline">{{ __('View questions') }} {!! icon('eye') !!}</a>
                    <a href="{{ route('exams.take', $open->token) }}" class="btn btn-primary">{{ __('Continue test') }} {!! icon('arrow-right') !!}</a>
                </div>
                <p class="qx-intro-note">{{ __('You have a test in progress. Time keeps running.') }}</p>
            @elseif (auth()->check() && $attemptsLeft <= 0)
                <div class="qx-intro-act">
                    <a href="{{ $paper->url() }}" class="btn btn-outline">{{ __('View questions') }} {!! icon('eye') !!}</a>
                    <a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="btn btn-primary">{{ __('Practice this paper') }}</a>
                </div>
                <p class="qx-intro-note">{{ __('You have used all attempts for this test.') }}</p>
            @else
                <form method="POST" action="{{ route('qb.paper.start', $paper->slug) }}" class="qx-intro-form">
                    @csrf
                    @include('site.partials.errors')
                    @guest
                        <div class="qx-guest">
                            <label><span>{{ __('Your name') }}</span><input class="qx-select" name="guest_name" value="{{ old('guest_name') }}" maxlength="120" autocomplete="name"></label>
                            <label><span>{{ __('Mobile number') }}</span><input class="qx-select" name="guest_phone" value="{{ old('guest_phone') }}" maxlength="20" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"></label>
                        </div>
                        <p class="qx-intro-note">{{ __('Used to find your result and merit later.') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a> {{ __('to save it to your dashboard.') }}</p>
                    @endguest
                    <div class="qx-intro-act">
                        <a href="{{ $paper->url() }}" class="btn btn-outline">{{ __('View questions') }} {!! icon('eye') !!}</a>
                        <button class="btn btn-primary">{!! icon('play') !!} {{ __('Start Exam') }}</button>
                    </div>
                    @auth<p class="qx-intro-note">{{ $attemptsLeft === 1 ? __(':n attempt left', ['n' => num($attemptsLeft)]) : __(':n attempts left', ['n' => num($attemptsLeft)]) }}</p>@endauth
                </form>
            @endif
        </section>

        <section class="qx-sidecard qx-intro-block">
            <h2>{{ __('Exam topics') }} ({{ num($sections->count()) }})</h2>
            <div class="qx-stats">@foreach ($sections as $name => $n)<span>{{ $name }} <b>{{ num($n) }}</b></span>@endforeach</div>
        </section>

        <section class="qx-sidecard qx-intro-block">
            <h2>{{ __('Exam details') }}</h2>
            <ul class="qx-checklist">
                <li>{!! icon('check') !!} {{ __('Questions appear in their original order, as in the real paper.') }}</li>
                <li>{!! icon('check') !!} {{ __('The timer starts when you press Start and does not pause. Answers are saved as you go.') }}</li>
                <li>{!! icon('check') !!} {{ __('The test submits automatically when time is up.') }}</li>
                <li>{!! icon('check') !!} {{ $rules['negative_mark'] > 0 ? __(':n marks are deducted for each wrong answer.', ['n' => num($rules['negative_mark'])]) : __('No marks are deducted for wrong answers.') }}</li>
                <li>{!! icon('check') !!} {{ __('Ranking: final marks, then fewer wrong answers, then shorter time.') }}</li>
            </ul>
            <p class="qx-intro-note">{{ __('These are the original exam rules set for this paper. Custom practice, with your own time and question count, is separate and does not affect this ranking.') }}</p>
        </section>
    </div>

    <aside class="qx-paper-side">
        <section class="qx-sidecard">
            <h2>{{ __('Leaderboard') }}</h2>
            @if ($leaders->isEmpty())
                <p class="qx-intro-note">{{ __('No one has taken this exam yet. Be the first.') }}</p>
            @else
                <ol class="qx-leaders">
                    @foreach ($leaders as $i => $a)
                        <li><b>{{ num($i + 1) }}</b><span>{{ $a->user?->name ?? $a->guest_name ?? __('Guest') }}</span><em>{{ num((float) $a->final_marks + 0) }}</em></li>
                    @endforeach
                </ol>
            @endif
        </section>
    </aside>
</div>
@endsection
