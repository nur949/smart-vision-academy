@extends('layouts.site')
@section('body_class', 'pg-info pg-tools')
@section('title', __('Study Tools: Clinical Calculators for Nurses'))
@section('description', __('Free clinical calculators for nursing and midwifery students: drug dosage, IV drip rate, BMI, pediatric dose, APGAR, GCS, NEWS2, EDD and more. Works on any phone.'))

@php
    $total = collect($groups)->flatten(1)->count();
    $more = [
        ['tools.reference', 'book-open', 'Reference charts', 'Normal lab values, vital signs by age and common abbreviations.'],
        ['tools.study', 'lightbulb', 'Study tools', 'Flashcards, quick revision and memory aids for exams.'],
        ['tools.clinical', 'clipboard', 'Clinical practice templates', 'Care plans, handover notes and checklists for ward duty.'],
    ];
    $ld = [
        '@'.'context' => 'https://schema.org',
        '@'.'type' => 'ItemList',
        'name' => __('Study Tools'),
        'itemListElement' => collect($groups)->flatten(1)->values()->map(fn ($t, $i) => [
            '@'.'type' => 'ListItem', 'position' => $i + 1, 'name' => __($t['name']), 'url' => route('tools.show', $t['slug']),
        ])->all(),
    ];
@endphp

@push('head')
    <meta name="keywords" content="nursing calculator bangla, drug dosage calculator, iv drip rate, apgar score, gcs, নার্সিং ক্যালকুলেটর">
    <link rel="stylesheet" href="{{ asset('assets/site/mod-tools.css') }}?v={{ filemtime(public_path('assets/site/mod-tools.css')) }}">
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@push('alpine')
    <script src="{{ asset('assets/site/mod-tools.js') }}?v={{ filemtime(public_path('assets/site/mod-tools.js')) }}" defer></script>
@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study Tools' => null], 'title' => 'Study Tools', 'text' => 'Clinical calculators and scores for ward duty and exams. Everything runs on your phone.'])

<section class="page-body">
    <div class="container tl-hub" x-data="toolSearch">
        <div class="tl-search">
            {!! icon('search') !!}
            <label for="tl-q" class="sr-only">{{ __('Search tools') }}</label>
            <input id="tl-q" type="search" class="input" placeholder="{{ __('Search, for example drip, GCS, EDD') }}" autocomplete="off" enterkeyhint="search" @input="filter">
            <span class="tl-count" x-text="countText">{{ num($total) }} {{ __('tools') }}</span>
        </div>

        <section class="tl-start" x-show="showStart" aria-labelledby="tl-start-h">
            <h2 id="tl-start-h">{{ __('Start here') }}</h2>
            <div class="tl-start-grid">
                @foreach ($start as $t)
                    <a href="{{ route('tools.show', $t['slug']) }}" class="tl-tile">
                        <span class="tl-ic">{!! icon($t['icon']) !!}</span>
                        <strong>{{ __($t['name']) }}</strong>
                        <small>{{ __($t['summary']) }}</small>
                    </a>
                @endforeach
            </div>
        </section>

        @foreach ($groups as $key => $tools)
            <section class="tl-group" data-group aria-labelledby="tl-g-{{ $key }}">
                <h2 id="tl-g-{{ $key }}">{{ __(\App\Support\ClinicalTools::GROUPS[$key]) }} <small>{{ num(count($tools)) }}</small></h2>
                <ul class="tl-list">
                    @foreach ($tools as $t)
                        <li data-search="{{ mb_strtolower($t['name'].' '.__($t['name']).' '.$t['summary'].' '.__($t['summary']).' '.$t['keywords']) }}">
                            <a href="{{ route('tools.show', $t['slug']) }}" class="tl-row">
                                <span class="tl-ic">{!! icon($t['icon']) !!}</span>
                                <span class="tl-row-t"><strong>{{ __($t['name']) }}</strong><small>{{ __($t['summary']) }}</small></span>
                                {!! icon('chevron-right', 'icon tl-go') !!}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        <div class="empty" x-show="none" x-cloak>{!! icon('search') !!}<h3>{{ __('No tool matches your search') }}</h3><p>{{ __('Try a shorter word, such as dose or score.') }}</p></div>

        @php $more = array_filter($more, fn ($m) => \Illuminate\Support\Facades\Route::has($m[0])); @endphp
        @if ($more)
            <section class="tl-group tl-more" data-group aria-labelledby="tl-more-h">
                <h2 id="tl-more-h">{{ __('More for your studies') }}</h2>
                <ul class="tl-list">
                    @foreach ($more as [$route, $ic, $name, $text])
                        <li data-search="{{ mb_strtolower($name.' '.__($name).' '.$text.' '.__($text)) }}">
                            <a href="{{ route($route) }}" class="tl-row">
                                <span class="tl-ic">{!! icon($ic) !!}</span>
                                <span class="tl-row-t"><strong>{{ __($name) }}</strong><small>{{ __($text) }}</small></span>
                                {!! icon('chevron-right', 'icon tl-go') !!}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="tl-note" role="note">
            {!! icon('alert') !!}
            <div>
                <p>{{ __('For learning and practice only. Always follow the prescriber\'s order and your hospital protocol.') }}</p>
                @unless (is_bn())<p lang="bn">শুধু শেখা ও অনুশীলনের জন্য। সবসময় ডাক্তারের লিখিত অর্ডার ও তোমার হাসপাতালের প্রোটোকল মেনে চলবে।</p>@endunless
            </div>
        </div>
    </div>
</section>
@endsection
