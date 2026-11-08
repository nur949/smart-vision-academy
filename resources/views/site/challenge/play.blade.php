<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Challenge') }} | {{ setting('site_name', 'Smart Vision Academy') }}</title>
    @if (icon_url())<link rel="icon" type="image/png" href="{{ icon_url() }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/student.css') }}?v={{ filemtime(public_path('assets/site/student.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/lms.css') }}?v={{ filemtime(public_path('assets/site/lms.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/core.css') }}?v={{ filemtime(public_path('assets/site/core.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-student.css') }}?v={{ filemtime(public_path('assets/site/ph-student.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/mod-challenge.css') }}?v={{ filemtime(public_path('assets/site/mod-challenge.css')) }}">
    <script nonce="{{ $cspNonce ?? '' }}">(function(){try{var d=document.documentElement,f=localStorage.getItem('sva-font'),t=localStorage.getItem('sva-theme');if(f)d.setAttribute('data-font',f);if(t==='light')d.setAttribute('data-theme','light');}catch(e){}})();</script>
    <link rel="stylesheet" href="{{ asset('assets/site/ph-light.css') }}?v={{ filemtime(public_path('assets/site/ph-light.css')) }}">
</head>
@php
    $letters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
    $pos = $player->position;
    $total = $challenge->question_count;
    $isLast = $pos >= $total;
    $rival = $player->role === 'creator' ? $challenge->opponent : $challenge->creator;
@endphp
<body class="stu-body ch-run-body {{ is_bn() ? 'lang-bn' : 'lang-en' }}">
<header class="ch-top">
    <div class="ch-wrap">
        <div class="ch-top-in">
            <div class="ch-top-t">
                <strong>{{ $challenge->title() }}</strong>
                <small>{{ $rival ? __('Against :name', ['name' => $rival->name]) : __('Waiting for an opponent') }}</small>
            </div>
            <div class="ch-clock" x-data="challengeClock" :class="stateClass" data-left="{{ $player->secondsLeft() }}"
                 data-warn-text="{{ __('30 seconds left.') }}" data-over-text="{{ __('Time is up. Saving your answers.') }}">
                <small>{{ __('Time left') }}</small>
                <span class="ch-clock-v" x-text="display">--:--</span>
                <span class="sr-only" aria-live="assertive" x-text="announce"></span>
            </div>
        </div>
        <div class="ch-steps" aria-hidden="true">
            @for ($i = 1; $i <= $total; $i++)<span class="{{ $i < $pos ? 'is-done' : ($i === $pos ? 'is-now' : '') }}"></span>@endfor
        </div>
    </div>
</header>

<main class="ch-wrap ch-stage">
    @if (session('error'))<div class="ch-note is-error" role="alert">{{ session('error') }}</div>@endif
    <p class="ch-qno">{{ __('Question :n of :t', ['n' => num($pos), 't' => num($total)]) }}</p>
    <form method="POST" action="{{ route('challenge.answer', $challenge->code) }}" data-ch-answer data-ch-once>
        @csrf
        <input type="hidden" name="position" value="{{ $pos }}">
        <fieldset class="ch-choices">
            <legend class="ch-q">{{ $q->question }}</legend>
            @if ($q->image)<img src="{{ media($q->image) }}" alt="" class="ch-img">@endif
            @foreach ((array) $q->options as $i => $opt)
                <label class="ch-choice"><input type="radio" name="option" value="{{ $i }}"><b>{{ $letters[$i] ?? $i + 1 }}</b><span>{{ $opt }}</span></label>
            @endforeach
        </fieldset>
        <div class="ch-go">
            <button type="submit" class="tbtn tbtn-purple">{{ $isLast ? __('Save and finish') : __('Save and next') }} {!! icon('arrow-right') !!}</button>
            <button type="submit" name="skip" value="1" class="tbtn tbtn-ghostdark">{{ __('Skip') }}</button>
        </div>
    </form>

    <div class="ch-run-foot">
        <span>{{ __('One answer per question. You cannot go back.') }}</span>
        <form method="POST" action="{{ route('challenge.finish', $challenge->code) }}" data-ch-once data-ch-confirm="{{ __('Finish now? Questions you have not answered count as unanswered.') }}">
            @csrf<button type="submit" class="ch-link-btn">{{ __('Finish now') }}</button>
        </form>
    </div>
</main>

<script src="{{ asset('assets/site/mod-challenge.js') }}?v={{ filemtime(public_path('assets/site/mod-challenge.js')) }}" defer></script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
</body>
</html>
