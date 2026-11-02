@extends('site.toolref.layout')
@php($section = 'clinical')
@section('tool')
@include('site.toolref.partials.print-bar', ['printHint' => 'One row per patient. Prints in landscape best.'])
<div class="tr-sheet tr-form tr-landscape">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Shift handover sheet'])
    <div class="tr-grid4">
        @include('site.toolref.partials.box', ['label' => 'Ward'])
        @include('site.toolref.partials.box', ['label' => 'Date', 'bxType' => 'date'])
        @include('site.toolref.partials.box', ['label' => 'Handed over by'])
        @include('site.toolref.partials.box', ['label' => 'Received by'])
    </div>
    <div class="table-wrap"><table class="tr-table tr-grid-table">
        <thead><tr><th>{{ __('Bed') }}</th><th>{{ __('Age, sex, diagnosis') }}</th><th>{{ __('Condition and vital signs') }}</th><th>{{ __('Lines, drains, oxygen') }}</th><th>{{ __('Pending: tests, drugs, reviews') }}</th><th>{{ __('Watch for') }}</th></tr></thead>
        <tbody>
        @for ($i = 0; $i < 8; $i++)
            <tr>
                <td class="tr-narrow"><input class="input" aria-label="{{ __('Bed') }}"></td>
                @foreach (['Age, sex, diagnosis', 'Condition and vital signs', 'Lines, drains, oxygen', 'Pending: tests, drugs, reviews', 'Watch for'] as $col)
                    <td><textarea class="textarea" rows="2" aria-label="{{ __($col) }}"></textarea></td>
                @endforeach
            </tr>
        @endfor
        </tbody>
    </table></div>
    <p class="tr-foot">{{ __('Hand over at the bedside where possible, and check the drug chart and fluid chart together.') }}</p>
</div>
@endsection
