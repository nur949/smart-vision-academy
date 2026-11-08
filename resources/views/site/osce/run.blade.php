<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $attempt->exam?->title }} | {{ setting('site_name', 'Smart Vision Academy') }}</title>
    @if (icon_url())<link rel="icon" type="image/png" href="{{ icon_url() }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/core.css') }}?v={{ filemtime(public_path('assets/site/core.css')) }}">
    <link rel="stylesheet" data-night href="{{ asset('assets/site/ph-student.css') }}?v={{ filemtime(public_path('assets/site/ph-student.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/mod-osce.css') }}?v={{ filemtime(public_path('assets/site/mod-osce.css')) }}">
    <script nonce="{{ $cspNonce ?? '' }}">(function(){try{var d=document.documentElement,f=localStorage.getItem('sva-font'),t=localStorage.getItem('sva-theme');if(f)d.setAttribute('data-font',f);if(t==='light')d.setAttribute('data-theme','light');}catch(e){}})();</script>
    <link rel="stylesheet" href="{{ asset('assets/site/ph-light.css') }}?v={{ filemtime(public_path('assets/site/ph-light.css')) }}">
</head>
@php
    $count = $stations->count();
    $pos = (int) $station->position;
    $phase = $station->phase;
    $items = $station->items();
    $ratingMax = (int) $station->snap('rating_max', 0);
    $scenario = trim((string) $station->snap('scenario', ''));
    $isLast = $pos >= $count;
    $draftUrl = route($route.'.draft', $attempt->code);
@endphp
<body class="stu-body os-run-body {{ is_bn() ? 'lang-bn' : 'lang-en' }}">
<header class="os-top">
    <div class="os-wrap">
        <div class="os-top-in">
            <div class="os-top-t">
                <strong>{{ $attempt->exam?->title }}</strong>
                <small>
                    @if ($examiner){{ __('Candidate') }}: {{ $attempt->user?->name }}@if ($attempt->user?->phone) · {{ $attempt->user->phone }}@endif
                    @else{{ __('Practice') }} · {{ $attempt->user?->name }}@endif
                </small>
            </div>
            <div class="os-top-r"><span>{{ __('Station :n of :t', ['n' => num($pos), 't' => num($count)]) }}</span></div>
        </div>
        <div class="os-steps" aria-hidden="true">
            @foreach ($stations as $s)<span class="{{ $s->position < $pos ? 'is-done' : ($s->position === $pos ? 'is-now' : '') }}"></span>@endforeach
        </div>
    </div>
</header>

<main class="os-wrap">
<div class="os-shell">
    <div>
        @foreach (['position', 'marks', 'global_rating', 'comment', 'osce'] as $key)
            @if ($errors->has($key))<div class="os-note is-error" role="alert">{{ $errors->first($key) }}</div>@endif
        @endforeach

        <div class="os-phase">
            <h1>{{ __('Station :n', ['n' => num($pos)]) }}: {{ $station->snap('title') }}</h1>
            <small>{{ __($station->typeLabel()) }} · {{ __(':m min', ['m' => num((int) $station->snap('minutes', 10))]) }}</small>
        </div>

        @if ($phase === 'reading')
            <div class="os-clock" x-data="osceClock" :class="stateClass" data-left="{{ $station->secondsLeft() }}" data-warn="0">
                <div><small>{{ __('Reading time') }}</small><span class="os-clock-v" x-text="display">--:--</span></div>
                <p class="os-clock-msg">{{ __('Read the task card. The station clock starts when reading time ends.') }}</p>
                <span class="sr-only" aria-live="polite" x-text="announce"></span>
            </div>
        @elseif ($phase === 'station')
            <div class="os-clock" x-data="osceClock" :class="stateClass" data-left="{{ $station->secondsLeft() }}" data-warn="60" data-hold="{{ $examiner ? 1 : 0 }}"
                 data-warn-text="{{ __('One minute left.') }}" data-over-text="{{ $examiner ? __('Time is up. Finish marking and save.') : __('Time is up. Moving to the checklist.') }}">
                <div><small>{{ __('Station time left') }}</small><span class="os-clock-v" x-text="display">--:--</span></div>
                <p class="os-clock-msg">{{ $examiner ? __('Tick each item as you see it. Ticks save as you go.') : __('Do the task as if an examiner is watching. One minute before the end the clock turns yellow.') }}</p>
                <span class="sr-only" aria-live="assertive" x-text="announce"></span>
            </div>
        @else
            <div class="os-note {{ $station->timed_out ? '' : 'is-ok' }}">{{ $station->timed_out ? __('Station time is over.') : __('Station finished before the time ran out.') }} {{ $examiner ? __('Finish the marks and save.') : __('Now mark yourself honestly: done only when the whole item was done.') }}</div>
        @endif

        <section class="os-card" aria-labelledby="os-task">
            <h2 id="os-task">{{ __('Task card') }}</h2>
            <p>{{ $station->snap('instructions') ?: __('Perform the skill named above on the patient or manikin.') }}</p>
        </section>

        @if ($scenario !== '')
            @if ($examiner || $phase === 'marking')
                <section class="os-notes is-open"><h2>{{ __('Examiner notes') }}</h2><p>{{ $scenario }}</p></section>
            @else
                <details class="os-notes"><summary>{{ __('Examiner notes, for the friend marking you') }}</summary><p>{{ $scenario }}</p></details>
            @endif
        @endif

        @if ($phase === 'reading')
            <form method="POST" action="{{ route($route.'.begin', $attempt->code) }}" class="os-actions" data-os-once>
                @csrf
                <input type="hidden" name="position" value="{{ $pos }}">
                <button type="submit" class="btn btn-primary">{{ __('Start the station now') }}</button>
            </form>
        @elseif ($phase === 'station' && ! $examiner)
            <form method="POST" action="{{ route($route.'.finish', $attempt->code) }}" class="os-actions" data-os-once>
                @csrf
                <input type="hidden" name="position" value="{{ $pos }}">
                <button type="submit" class="btn btn-primary">{{ __('I have finished this station') }}</button>
                <span class="os-muted">{{ __('The checklist opens after the station.') }}</span>
            </form>
        @endif

        @if (($phase === 'station' && $examiner) || $phase === 'marking')
            <form method="POST" action="{{ route($route.'.mark', $attempt->code) }}" class="os-form" x-data="osceMarks" @change="changed" data-os-once
                  data-draft-url="{{ $draftUrl }}" data-saving-text="{{ __('Saving...') }}" data-saved-text="{{ __('Saved') }}" data-failed-text="{{ __('Not saved. Check the connection.') }}">
                @csrf
                <input type="hidden" name="position" value="{{ $pos }}">
                <div class="os-score-live">
                    <div><small>{{ __('Checklist score') }}</small> <b><span x-text="score">0</span> / <span x-text="total">0</span></b></div>
                    <small>{{ __('Done = full marks, partly = half, not done = 0. Pass mark :p%.', ['p' => num((int) $station->snap('pass_percent', 60))]) }}</small>
                </div>
                <ol class="os-items">
                    @foreach ($items as $i => $item)
                        @php $picked = old("marks.$i", $station->markFor($i)); @endphp
                        <li class="os-item" data-item data-marks="{{ (float) $item['marks'] }}">
                            <div class="os-item-t"><span class="os-n">{{ num($i + 1) }}</span><span>{{ $item['label'] }}<small>{{ trans_choice(':n mark|:n marks', (float) $item['marks'] == 1 ? 1 : 2, ['n' => num((float) $item['marks'])]) }}</small></span></div>
                            <div class="os-seg" role="radiogroup" aria-label="{{ __('Item :n', ['n' => num($i + 1)]) }}">
                                <label><input type="radio" name="marks[{{ $i }}]" value="done" @checked($picked === 'done')>{{ __('Done') }}</label>
                                <label><input type="radio" name="marks[{{ $i }}]" value="partial" @checked($picked === 'partial')>{{ __('Partly') }}</label>
                                <label><input type="radio" name="marks[{{ $i }}]" value="not" @checked($picked === 'not')>{{ __('Not done') }}</label>
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($ratingMax > 0)
                    @php $rated = (int) old('global_rating', $station->global_rating); @endphp
                    <fieldset class="os-field">
                        <legend>{{ __('Global rating') }}</legend>
                        <small>{{ __('Overall impression of the station, from 1 (clear fail) to :n (excellent).', ['n' => num($ratingMax)]) }}</small>
                        <div class="os-rating">
                            @for ($r = 1; $r <= $ratingMax; $r++)
                                <label><input type="radio" name="global_rating" value="{{ $r }}" @checked($rated === $r) required>{{ num($r) }}</label>
                            @endfor
                        </div>
                    </fieldset>
                @endif
                <label class="os-field">
                    <span>{{ $examiner ? __('Comments for the candidate') : __('Notes to yourself') }}</span>
                    <textarea name="comment" maxlength="2000" rows="3">{{ old('comment', $station->comment) }}</textarea>
                </label>
                <div class="os-actions">
                    <button type="submit" class="btn btn-primary">{{ $isLast ? __('Save and finish the OSCE') : __('Save and go to station :n', ['n' => num($pos + 1)]) }}</button>
                    <span class="os-save" aria-live="polite" x-text="saveState"></span>
                </div>
            </form>
        @endif
    </div>

    <aside class="os-side-col" aria-label="{{ __('Circuit') }}">
        <ol class="os-plan">
            @foreach ($stations as $s)
                <li class="{{ $s->position === $pos ? 'is-now' : '' }}">
                    <span class="os-n">{{ num($s->position) }}</span>
                    <span>{{ $s->snap('title') }}</span>
                    <small>
                        @if ($s->phase === 'done'){{ num((float) $s->score) }}/{{ num((float) $s->total) }}
                        @elseif ($s->position === $pos){{ __('Now') }}
                        @else{{ __(':m min', ['m' => num((int) $s->snap('minutes', 10))]) }}@endif
                    </small>
                </li>
            @endforeach
        </ol>
        <form method="POST" action="{{ route($route.'.end', $attempt->code) }}" class="os-end" data-os-confirm="{{ __('End the OSCE now? Stations not yet marked will score zero.') }}">
            @csrf
            <button type="submit" class="btn btn-outline">{{ __('End OSCE now') }}</button>
        </form>
    </aside>
</div>
</main>

<script src="{{ asset('assets/site/mod-osce.js') }}?v={{ filemtime(public_path('assets/site/mod-osce.js')) }}" defer></script>
<script src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" defer></script>
</body>
</html>
