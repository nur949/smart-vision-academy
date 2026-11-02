@php
    $dq = \App\Services\DailyQuestion::enabled() ? \App\Services\DailyQuestion::today() : null;
@endphp
@if ($dq)
@php
    $dqUser = auth()->user();
    $dqDate = \App\Services\DailyQuestion::date();
    $dqChosen = $dqUser && ! $dqUser->isStaff()
        ? \App\Models\DailyQuestionAnswer::where('user_id', $dqUser->id)->where('date', $dqDate)->value('chosen')
        : session('engage_dq.'.$dqDate);
    $dqDone = $dqChosen !== null;
    $dqStats = \App\Services\DailyQuestion::stats();
    $dqLetters = is_bn() ? \App\Models\Question::LETTERS_BN : \App\Models\Question::LETTERS;
@endphp
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-engage.js') }}?v={{ filemtime(public_path('assets/site/mod-engage.js')) }}" defer></script>@endpush
<section class="tsec" id="todays-question">
    <div class="container">
        <div class="hm-head"><h2>{{ __("Today's question") }}<span class="hd-cur" aria-hidden="true">_</span></h2>@if (Route::has('qb.fast'))<a href="{{ route('qb.fast') }}">{{ __('Practice more MCQs') }}</a>@endif</div>
        <div class="eg-dq">
            <div class="eg-card" x-data="dailyQuestion" data-url="{{ route('engage.daily.answer') }}" data-question="{{ $dq['id'] }}" data-done="{{ $dqDone ? '1' : '0' }}" data-failed="{{ __('Could not save your answer. Please try again.') }}">
                <p class="eg-muted" style="margin:0 0 8px">{{ local_date(now(), 'l, d M Y') }}</p>
                <p class="eg-dq-q">{{ $dq['question'] }}</p>
                @if ($dq['image'])<img src="{{ media($dq['image']) }}" alt="" class="eg-dq-img" loading="lazy">@endif
                <div class="eg-dq-opts" role="group" aria-label="{{ __('Options') }}">
                    @foreach ($dq['options'] as $i => $opt)
                        <button type="button" class="eg-opt {{ $dqDone && $i === $dq['correct'] ? 'is-right' : '' }} {{ $dqDone && $i === (int) $dqChosen && $i !== $dq['correct'] ? 'is-wrong' : '' }}" data-i="{{ $i }}" @click="choose" @disabled($dqDone)><b>{{ $dqLetters[$i] ?? $i + 1 }}</b><span>{{ $opt }}</span></button>
                    @endforeach
                </div>
                <p class="eg-err" x-show="hasError" x-text="error" role="alert"></p>
                @if ($dqDone)
                    <div class="eg-dq-result">
                        <p class="eg-dq-verdict {{ (int) $dqChosen === $dq['correct'] ? 'good' : '' }}">{{ (int) $dqChosen === $dq['correct'] ? __('Correct. Well done.') : __('Not correct. The right answer is marked.') }}</p>
                        @if ($dq['explanation'])<p class="eg-dq-exp">{{ $dq['explanation'] }}</p>@endif
                        <p class="eg-muted" style="margin:8px 0 0">{{ __('Come back tomorrow for a new question.') }}</p>
                    </div>
                @else
                    <div class="eg-dq-result" x-show="done" x-cloak aria-live="polite">
                        <p class="eg-dq-verdict" :class="goodClass" x-text="verdict"></p>
                        <p class="eg-dq-exp" x-show="hasExplanation" x-text="explanation"></p>
                        <p class="eg-muted" style="margin:8px 0 0" x-show="hasStats" x-text="stats"></p>
                    </div>
                @endif
            </div>
            <aside class="eg-dq-side">
                <div class="eg-card eg-dq-stat">
                    @if ($dqStats['total'])
                        <strong>{{ num($dqStats['total']) }}</strong>
                        <span class="eg-muted">{{ __(':n students answered today, :p% correct', ['n' => num($dqStats['total']), 'p' => num($dqStats['pct'])]) }}</span>
                    @else
                        <strong>{{ __('Be the first') }}</strong>
                        <span class="eg-muted">{{ __('No student has answered today yet.') }}</span>
                    @endif
                </div>
                <div class="eg-card">
                    @auth
                        <p>{{ __('Your answer counts toward your study streak. Answer every day to keep it going.') }}</p>
                        <div class="eg-dq-links" style="margin-top:12px">
                            <a href="{{ route('student.achievements') }}" class="btn btn-sm btn-outline">{{ __('My achievements') }}</a>
                            <a href="{{ route('engage.leaderboard') }}" class="btn btn-sm btn-outline">{{ __('Weekly leaderboard') }}</a>
                        </div>
                    @else
                        <p>{{ __('Log in to keep your answers, build a study streak and earn badges.') }}</p>
                        <div class="eg-dq-links" style="margin-top:12px">
                            <a href="{{ route('login') }}" class="btn btn-sm btn-primary">{{ __('Log in') }}</a>
                            <a href="{{ route('engage.leaderboard') }}" class="btn btn-sm btn-outline">{{ __('Weekly leaderboard') }}</a>
                        </div>
                    @endauth
                </div>
            </aside>
        </div>
    </div>
</section>
@endif
