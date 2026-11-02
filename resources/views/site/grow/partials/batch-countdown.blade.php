{{-- Admission countdown for a course: real course deadline, else the next open batch start. Usage: @include('site.grow.partials.batch-countdown', ['course' => $course]) --}}
@php
    $dl = isset($course) && $course ? \App\Services\Grow\Proof::deadline($course) : null;
    if ($dl) {
        $mins = max(0, (int) now()->diffInMinutes($dl['at'], false));
        $d = intdiv($mins, 1440);
        $h = intdiv($mins % 1440, 60);
        $initial = $d > 0
            ? num($d).' '.__('days').' '.num($h).' '.__('hours')
            : num($h).' '.__('hours').' '.num($mins % 60).' '.__('min');
    }
@endphp
@if ($dl && $mins > 0)
@include('site.grow.partials.assets')
<div class="grow-count" x-data="countdown" data-deadline="{{ $dl['at']->toIso8601String() }}" data-days="{{ __('days') }}" data-hours="{{ __('hours') }}" data-mins="{{ __('min') }}" data-left="" data-ended-label="{{ __('Admission closed') }}">
    {!! icon('timer') !!}
    <span>
        @if ($dl['batch']){{ __('Admission for :batch closes in', ['batch' => $dl['batch']]) }}@else{{ __('Admission closes in') }}@endif
        <strong x-text="label">{{ $initial }}</strong>
    </span>
</div>
@endif
