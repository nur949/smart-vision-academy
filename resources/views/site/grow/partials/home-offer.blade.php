{{-- Home page strip: nearest real admission deadline + recent enrollments. Renders nothing when neither exists. --}}
@php
    $homeCourse = \App\Services\Grow\Proof::homeCourse();
    $homeProof = \App\Services\Grow\Proof::line();
@endphp
@if ($homeCourse || $homeProof)
@include('site.grow.partials.assets')
<div class="container">
    <div class="grow-home">
        @if ($homeCourse)
            @include('site.grow.partials.batch-countdown', ['course' => $homeCourse])
            <a href="{{ route('courses.show', $homeCourse->slug) }}" class="btn btn-outline btn-sm">{{ $homeCourse->label() }} {!! icon('arrow-right') !!}</a>
        @endif
        @if ($homeProof)<p class="grow-proof">{!! icon('users') !!} <span>{{ $homeProof }}</span></p>@endif
    </div>
</div>
@endif
