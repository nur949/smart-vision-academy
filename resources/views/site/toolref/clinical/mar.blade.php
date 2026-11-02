@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
@include('site.toolref.partials.print-bar', ['printHint' => 'Prints in landscape best. For practice only; use your hospital\'s official chart on the ward.'])
<div class="tr-sheet tr-form tr-landscape">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Medication administration record (practice)'])
    <div class="tr-grid4">
        @include('site.toolref.partials.box', ['label' => 'Bed and ward'])
        @include('site.toolref.partials.box', ['label' => 'Age and weight'])
        @include('site.toolref.partials.box', ['label' => 'Allergies'])
        @include('site.toolref.partials.box', ['label' => 'Week starting', 'bxType' => 'date'])
    </div>
    <div class="table-wrap"><table class="tr-table tr-grid-table">
        <thead>
            <tr><th>{{ __('Drug (generic name)') }}</th><th>{{ __('Dose') }}</th><th>{{ __('Route') }}</th><th>{{ __('Frequency') }}</th><th>{{ __('Time') }}</th>
            @foreach (['Day 1', 'Day 2', 'Day 3', 'Day 4', 'Day 5', 'Day 6', 'Day 7'] as $day)<th class="tr-day">{{ __($day) }}</th>@endforeach</tr>
        </thead>
        <tbody>
        @for ($i = 0; $i < 8; $i++)
            <tr>
                <td><input class="input" aria-label="{{ __('Drug (generic name)') }}"></td><td><input class="input" aria-label="{{ __('Dose') }}"></td><td><input class="input" aria-label="{{ __('Route') }}"></td><td><input class="input" aria-label="{{ __('Frequency') }}"></td><td><input class="input" aria-label="{{ __('Time') }}"></td>
                @for ($d = 0; $d < 7; $d++)<td class="tr-day"><input class="input" aria-label="{{ __('Initials') }}"></td>@endfor
            </tr>
        @endfor
        </tbody>
    </table></div>
    <p class="tr-foot">{{ __('Write your initials when a dose is given. Codes: R refused, H held (write why), N nil by mouth, A absent.') }}</p>
    <p class="tr-foot">{{ __('Before each dose check the rights: right patient, drug, dose, route, time, documentation and reason.') }}</p>
</div>
@endsection
