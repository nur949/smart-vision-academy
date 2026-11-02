@extends('site.toolref.layout')
@php
    $title = $drug->generic_name;
    $text = $drug->drug_class ? $drug->drug_class.'. '.\Illuminate\Support\Str::limit((string) $drug->uses, 140) : \Illuminate\Support\Str::limit((string) $drug->uses, 160);
    $studyNote = true;
    $midCrumbs = ['Drug reference' => route('tools.reference.show', 'drugs')];
    $ld = ['@type' => 'MedicalWebPage', 'about' => array_filter(['@type' => 'Drug', 'name' => $drug->generic_name, 'nonProprietaryName' => $drug->generic_name, 'drugClass' => $drug->drug_class ? ['@type' => 'DrugClass', 'name' => $drug->drug_class] : null])];
@endphp
@section('tool')
@include('site.toolref.partials.print-bar')
<div class="tr-detail">
<article class="tr-sheet">
    @include('site.toolref.partials.sheet-head', ['sheetTitle' => $drug->generic_name])
    <dl class="tr-dl">
        @if ($drug->drug_class)<dt>{{ __('Class') }}</dt><dd>{{ $drug->drug_class }}</dd>@endif
        @if ($drug->brand_examples)<dt>{{ __('Brand examples in Bangladesh') }}</dt><dd>{{ $drug->brand_examples }}</dd>@endif
        @if ($drug->uses)<dt>{{ __('Uses') }}</dt><dd>{{ $drug->uses }}</dd>@endif
        <dt>{{ __('Usual adult dose') }}</dt><dd>{{ $drug->adult_dose ?: __('Dose depends on the patient. Follow the prescriber\'s order.') }}</dd>
        @if ($drug->side_effects)<dt>{{ __('Side effects') }}</dt><dd>{{ $drug->side_effects }}</dd>@endif
    </dl>
    @if ($drug->nursing_considerations)
        <h2 class="tr-h2">{{ __('Nursing considerations') }}</h2>
        <ul class="tr-points">
        @foreach (preg_split('/\r\n|\r|\n/', $drug->nursing_considerations) as $line)
            @if (trim($line) !== '')<li>{{ $line }}</li>@endif
        @endforeach
        </ul>
    @endif
    @if ($interactions->isNotEmpty())
        <h2 class="tr-h2">{{ __('Known interactions') }}</h2>
        <ul class="tr-ix">
        @foreach ($interactions as $ix)
            @php($other = $ix->drug_a_id === $drug->id ? $ix->drugB : $ix->drugA)
            <li class="sev-{{ $ix->severity }}"><span class="tr-sev">{{ __($ix->severityLabel()) }}</span>
                <div><strong>@if ($other?->is_active)<a href="{{ $other->url() }}">{{ $other->generic_name }}</a>@else{{ $other?->generic_name }}@endif</strong>
                <p>{{ $ix->effect }}</p>@if ($ix->nursing_action)<p class="tr-act"><b>{{ __('Nursing action:') }}</b> {{ $ix->nursing_action }}</p>@endif</div></li>
        @endforeach
        </ul>
    @endif
</article>
<aside class="no-print">
    <a href="{{ route('tools.reference.show', ['slug' => 'drug-interactions', 'drugs' => [$drug->id]]) }}" class="btn btn-primary btn-block">{!! icon('alert') !!} {{ __('Check with other drugs') }}</a>
    <a href="{{ route('tools.reference.show', 'drugs') }}" class="btn btn-outline btn-block mt-2">{{ __('All drugs') }}</a>
</aside>
</div>
@endsection
