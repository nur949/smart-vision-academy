@extends('site.toolref.layout')
@php($studyNote = true)
@section('tool')
<div class="tr-detail tr-detail-wide">
<form method="GET" action="{{ route('tools.reference.show', 'drug-interactions') }}" class="tr-picker" x-data="trFilter">
    <div class="tr-picker-head">
        <h2 class="tr-h2">{{ __('1. Pick the drugs') }}</h2>
        <label class="sr-only" for="tr-filter">{{ __('Filter the list') }}</label>
        <input type="search" id="tr-filter" class="input" placeholder="{{ __('Type to filter the list') }}" x-model="q" @input="apply">
    </div>
    @if ($drugs->isEmpty())
        @include('site.toolref.partials.empty')
    @else
    <div class="tr-checks">
    @foreach ($drugs as $d)
        <label class="tr-check" data-name="{{ \Illuminate\Support\Str::lower($d->generic_name.' '.$d->drug_class) }}">
            <input type="checkbox" name="drugs[]" value="{{ $d->id }}" @checked(in_array($d->id, $picked, true))>
            <span>{{ $d->generic_name }}</span>
        </label>
    @endforeach
    </div>
    @endif
    <div class="tr-picker-foot">
        <button class="btn btn-primary">{!! icon('search') !!} {{ __('Check interactions') }}</button>
        @if ($picked)<a href="{{ route('tools.reference.show', 'drug-interactions') }}" class="btn btn-outline">{{ __('Start again') }}</a>@endif
    </div>
</form>
<section class="tr-result tr-sheet" aria-live="polite">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Drug interaction check'])
    <h2 class="tr-h2">{{ __('2. Result') }}</h2>
    @if (count($picked) < 2)
        <p class="muted">{{ __('Pick at least two drugs and press Check interactions.') }}</p>
    @elseif ($found->isEmpty())
        <p class="tr-ok">{!! icon('check-circle') !!} {{ __('No interaction between these drugs is listed in our library.') }}</p>
        <p class="muted small">{{ __('Our list covers common combinations only. No entry here does not mean the combination is safe.') }}</p>
    @else
        <p class="muted small">{{ __(':n interactions found among :d drugs.', ['n' => num($found->count()), 'd' => num(count($picked))]) }}</p>
        <ul class="tr-ix">
        @foreach ($found as $ix)
            <li class="sev-{{ $ix->severity }}"><span class="tr-sev">{{ __($ix->severityLabel()) }}</span>
                <div><strong>{{ $ix->drugA->generic_name }} + {{ $ix->drugB->generic_name }}</strong>
                <p>{{ $ix->effect }}</p>@if ($ix->nursing_action)<p class="tr-act"><b>{{ __('Nursing action:') }}</b> {{ $ix->nursing_action }}</p>@endif</div></li>
        @endforeach
        </ul>
        @include('site.toolref.partials.print-bar', ['printLabel' => 'Print result'])
    @endif
</section>
</div>
@endsection
