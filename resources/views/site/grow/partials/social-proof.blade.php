{{-- Real recent enrollment count. Hidden entirely below the threshold setting. Usage: @include('site.grow.partials.social-proof', ['course' => $course ?? null]) --}}
@php $proofLine = \App\Services\Grow\Proof::line($course ?? null); @endphp
@if ($proofLine)
@include('site.grow.partials.assets')
<p class="grow-proof">{!! icon('users') !!} <span>{{ $proofLine }}</span></p>
@endif
