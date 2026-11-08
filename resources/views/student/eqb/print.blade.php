<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{{ $paper->title }} | {{ setting('site_name', 'Smart Vision Academy') }}</title>
@if (icon_url())<link rel="icon" type="image/png" href="{{ icon_url() }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
<link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
<link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/site/eqb-print.css') }}?v={{ filemtime(public_path('assets/site/eqb-print.css')) }}">
</head>
<body class="{{ is_bn() ? 'lang-bn' : 'lang-en' }}">
@php
    $mins = $paper->duration_minutes;
    $hasKeyPage = ($showKey || $showExplanations) && $questions->isNotEmpty();
    $missing = $hasKeyPage ? $questions->filter(fn ($q) => ! isset($answerable[$q->id]))->count() : 0;
    $mark = fn ($n) => num(rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.'));
@endphp

<div class="ep-bar" role="toolbar" aria-label="{{ __('Paper actions') }}">
    <a href="{{ route('student.eqb.papers') }}" class="ep-btn ep-btn-quiet">{{ __('My papers') }}</a>
    <a href="{{ route('student.eqb.edit', $paper) }}" class="ep-btn ep-btn-quiet">{{ __('Edit') }}</a>
    <button type="button" class="ep-btn" data-eqb-print>{{ __('Print or save as PDF') }}</button>
    <p class="ep-tip">{{ __('To save a PDF, choose Save as PDF as the printer in the print window.') }}</p>
    @if (session('success'))<p class="ep-flash" role="status">{{ session('success') }}</p>@endif
</div>

<main class="ep-sheet">
    <header class="ep-head">
        @if ($paper->exam_line)<p class="ep-exam">{{ $paper->exam_line }}</p>@endif
        <h1>{{ $paper->title }}</h1>
        <div class="ep-meta">
            <span>{{ __('Time') }}: <b>{{ $mins ? (intdiv($mins, 60) ? __(':h hr :m min', ['h' => num(intdiv($mins, 60)), 'm' => num($mins % 60)]) : __(':n minutes', ['n' => num($mins)])) : '-' }}</b></span>
            <span>{{ __('Questions') }}: <b>{{ num($questions->count()) }}</b></span>
            <span>{{ __('Total marks') }}: <b>{{ $mark($total) }}</b></span>
        </div>
        <div class="ep-cand">
            <span>{{ __('Name') }}:</span><i></i>
            <span>{{ __('Roll') }}:</span><i class="ep-short"></i>
        </div>
        @if ($paper->instructions)<div class="ep-ins"><strong>{{ __('Instructions') }}</strong><p>{{ $paper->instructions }}</p></div>@endif
    </header>

    @if ($questions->isEmpty())
        <p class="ep-none">{{ __('The questions in this paper are no longer available.') }}</p>
    @else
        <ol class="ep-qs {{ $paper->two_columns ? 'ep-cols' : '' }}">
            @foreach ($questions as $q)
                @php $qm = \App\Services\Eqb::marksFor($q, $per); @endphp
                <li class="ep-q">
                    <div class="ep-q-line">
                        <span class="ep-qn">{{ num($loop->iteration) }}.</span>
                        <p class="ep-qt">{{ $q->question }}</p>
                        @if (! $q->isMcq())<span class="ep-qm">{{ $mark($qm) }}</span>@endif
                    </div>
                    @if ($q->image)<img src="{{ media($q->image) }}" alt="" class="ep-img">@endif
                    @if ($q->isMcq() && $q->options)
                        <ol class="ep-opts {{ collect($q->options)->max(fn ($o) => mb_strlen((string) $o)) > 28 ? 'ep-opts-long' : '' }}">
                            @foreach ($q->options as $i => $opt)<li><span>{{ $letters[$i] ?? ($i + 1) }}.</span> {{ $opt }}</li>@endforeach
                        </ol>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    @if ($hasKeyPage)
        <section class="ep-key" aria-labelledby="ep-key-h">
            <h2 id="ep-key-h">{{ $showKey ? __('Answer key') : __('Explanations') }}</h2>
            <p class="ep-key-sub">{{ $paper->title }}</p>
            @if ($showKey)
                <ol class="ep-keygrid">
                    @foreach ($questions as $q)
                        @if ($q->isMcq())
                            <li><span>{{ num($loop->iteration) }}.</span> <b>{{ isset($answerable[$q->id]) && $q->correct_option !== null ? ($letters[(int) $q->correct_option] ?? '-') : '-' }}</b></li>
                        @endif
                    @endforeach
                </ol>
            @endif
            @php $notes = $questions->map(fn ($q, $i) => [$i + 1, $q])->filter(fn ($row) => isset($answerable[$row[1]->id]) && (($showKey && ! $row[1]->isMcq() && $row[1]->model_answer) || ($showExplanations && $row[1]->explanation))); @endphp
            @if ($notes->isNotEmpty())
                <ol class="ep-notes">
                    @foreach ($notes as [$no, $q])
                        <li>
                            <span class="ep-qn">{{ num($no) }}.</span>
                            <div>
                                @if ($q->isMcq() && $showKey && $q->correct_option !== null)<p class="ep-ans"><b>{{ $letters[(int) $q->correct_option] ?? '' }}. {{ $q->options[(int) $q->correct_option] ?? '' }}</b></p>@endif
                                @if ($showKey && ! $q->isMcq() && $q->model_answer)<p class="ep-model"><strong>{{ __('Model answer') }}:</strong> {{ $q->model_answer }}</p>@endif
                                @if ($showExplanations && $q->explanation)<p class="ep-expl">{{ $q->explanation }}</p>@endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif
            @if ($missing)<p class="ep-key-note">{{ __(':n answers are not released yet and are left out.', ['n' => num($missing)]) }}</p>@endif
        </section>
    @endif

    <footer class="ep-foot">{{ setting('site_name', 'Smart Vision Academy') }}</footer>
</main>
<script src="{{ asset('assets/site/mod-eqb.js') }}?v={{ filemtime(public_path('assets/site/mod-eqb.js')) }}" defer></script>
</body>
</html>
