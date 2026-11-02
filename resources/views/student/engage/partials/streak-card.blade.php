@php
    $streakStats = \App\Services\Streak::stats(auth()->user());
    $streakToday = \App\Services\Streak::today();
    $streakOn = array_flip($streakStats['recent']);
@endphp
@once
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush
@endonce
<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Study streak') }}</h2><a href="{{ route('student.streak') }}" class="ld-link">{{ __('Full history') }} {!! icon('arrow-right') !!}</a></div>
    <div class="eg-streak">
        <div class="eg-streak-n">
            <div><strong>{{ num($streakStats['current']) }}</strong><small>{{ __('Current streak (days)') }}</small></div>
            <div><strong>{{ num($streakStats['longest']) }}</strong><small>{{ __('Longest streak (days)') }}</small></div>
        </div>
        <div>
            <div class="eg-heat" role="img" aria-label="{{ __('Study days in the last 30 days: :n', ['n' => num(count($streakStats['recent']))]) }}">
                @for ($i = 29; $i >= 0; $i--)
                    @php $d = $streakToday->copy()->subDays($i)->toDateString(); @endphp
                    <span class="{{ isset($streakOn[$d]) ? 'on' : '' }} {{ $i === 0 ? 'today' : '' }}" title="{{ local_date($d, 'd M') }}"></span>
                @endfor
            </div>
            <div class="eg-heat-legend"><span>{{ __('30 days ago') }}</span><span>{{ __('Today') }}</span></div>
        </div>
    </div>
    <p class="lc-empty" style="margin-top:10px">
        @if ($streakStats['active_today']){{ __('Today counts. Come back tomorrow to keep the streak.') }}@elseif ($streakStats['current']){{ __('Study today to keep your :n-day streak.', ['n' => num($streakStats['current'])]) }}@else{{ __('Complete a lesson or answer a few MCQs to start a streak.') }}@endif
    </p>
</section>
