@extends('layouts.site')
@php
    $meta = [
        'pharmacology' => [
            'Pharmacology chart', '*Pharmacology* chart',
            'Drug classes with how they work, common examples, side effects to watch and what the nurse does.',
            'Nursing pharmacology chart: drug classes, mechanism, examples, key side effects and nursing points for exams and ward work.',
            'pill', 'Search a class or drug: beta blocker, furosemide',
        ],
        'microbiology' => [
            'Microbiology reference', '*Microbiology* reference',
            'Common organisms with Gram stain, shape, the diseases they cause and the usual drug of choice.',
            'Microbiology quick reference for nursing students: Gram stain, shape, diseases and drug of choice for common bacteria, viruses and fungi.',
            'microscope', 'Search an organism or disease: typhoid, TB',
        ],
        'pathophysiology' => [
            'Pathophysiology flowcharts', '*Pathophysiology* flowcharts',
            'How each condition develops, step by step, from the first trigger to the signs you see at the bedside.',
            'Step-by-step pathophysiology flowcharts for shock, DKA, myocardial infarction, heart failure, sepsis, asthma, pre-eclampsia and stroke.',
            'heart-pulse', 'Search a condition: sepsis, DKA',
        ],
    ][$kind];
    [$name, $heading, $lead, $seo, $ic, $placeholder] = $meta;
@endphp
@section('body_class', 'pg-info')
@section('title', __($name))
@section('description', __($seo))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), $name => null], 'title' => $heading, 'text' => $lead])
<section class="page-body"><div class="container">
    <nav class="ts-tabs" aria-label="{{ __('Reference charts') }}">
        @foreach (['pharmacology' => 'Pharmacology', 'microbiology' => 'Microbiology', 'pathophysiology' => 'Pathophysiology'] as $k => $label)
            <a href="{{ route('tools.study.'.$k) }}" class="{{ $kind === $k ? 'active' : '' }}" @if ($kind === $k) aria-current="page" @endif>{{ __($label) }}</a>
        @endforeach
    </nav>

    @if ($notes->count())
        <div data-ts-filter>
            <div class="ts-filterbar">
                <div class="ts-search ts-search-inline">
                    {!! icon('search') !!}
                    <input type="search" class="input" data-filter-q placeholder="{{ __($placeholder) }}" aria-label="{{ __('Filter') }}" maxlength="60">
                </div>
                @if ($categories->count() > 1)
                    <div class="blog-bar ts-chips">
                        <button type="button" class="chip active" data-cat="">{{ __('All') }}</button>
                        @foreach ($categories as $cat)<button type="button" class="chip" data-cat="{{ $cat }}">{{ __($cat) }}</button>@endforeach
                    </div>
                @endif
            </div>

            <div class="{{ $kind === 'pathophysiology' ? 'ts-flows' : 'ts-refs' }}">
                @foreach ($notes as $note)
                    <article class="{{ $kind === 'pathophysiology' ? 'ts-flowcard' : 'ts-ref' }}" id="n{{ $note->id }}" data-item data-cat="{{ $note->category }}" data-text="{{ mb_strtolower($note->title.' '.$note->title_bn.' '.$note->category.' '.$note->summary.' '.collect($note->body ?? [])->pluck('value')->implode(' ')) }}">
                        <header>
                            <h2>{{ $note->label() }}</h2>
                            @if ($note->category)<span class="ts-tag">{{ __($note->category) }}</span>@endif
                        </header>
                        @if (is_bn() && $note->title_bn)<p class="ts-ref-en">{{ $note->title }}</p>@endif
                        @if ($note->summary)<p class="ts-ref-sum">{{ $note->summary }}</p>@endif

                        @if ($kind === 'pathophysiology')
                            <ol class="ts-flow">
                                @foreach ($note->steps ?? [] as $i => $step)
                                    <li><span class="ts-flow-n">{{ num($i + 1) }}</span><span class="ts-flow-t">{{ $step }}</span></li>
                                @endforeach
                            </ol>
                        @endif

                        @if (! empty($note->body))
                            <dl class="ts-dl">
                                @foreach ($note->body as $row)
                                    <div><dt>{{ __($row['label'] ?? '') }}</dt><dd>{{ $row['value'] ?? '' }}</dd></div>
                                @endforeach
                            </dl>
                        @endif
                    </article>
                @endforeach
            </div>
            <div class="empty" data-filter-empty hidden>{!! icon('search') !!}<h3>{{ __('Nothing matches your search') }}</h3></div>
        </div>
        <p class="ts-hint">{{ __('For revision only. Always follow the current national guideline, the prescriber and the hospital protocol for real patients.') }}</p>
    @else
        <div class="empty">{!! icon($ic) !!}<h3>{{ __('Nothing published yet') }}</h3></div>
    @endif
</div></section>
@endsection
