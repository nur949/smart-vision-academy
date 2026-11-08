{{-- Loaded once per page by the Question Bank question card: builder styles, script and the basket shortcut. --}}
@pushOnce('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-eqb.css') }}?v={{ filemtime(public_path('assets/site/mod-eqb.css')) }}">
@endPushOnce
@pushOnce('scripts')
@php $eqbCount = count(\App\Services\Eqb::basketIds(auth()->user())); @endphp
<a href="{{ route('student.eqb.basket') }}" class="eq-fab" data-eqb-fab @if (! $eqbCount) hidden @endif>{!! icon('clipboard') !!} <span>{{ __('Question basket') }}</span> <b data-eqb-count>{{ num($eqbCount) }}</b></a>
<script src="{{ asset('assets/site/mod-eqb.js') }}?v={{ filemtime(public_path('assets/site/mod-eqb.js')) }}" defer></script>
@endPushOnce
