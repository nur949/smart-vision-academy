@extends('layouts.site')
@section('body_class', 'pg-info pg-tools')
@section('title', __($tool['title']))
@section('description', __($tool['description']))

@php
    $ld = [
        '@'.'context' => 'https://schema.org',
        '@'.'type' => 'WebApplication',
        'name' => __($tool['title']),
        'url' => route('tools.show', $slug),
        'description' => __($tool['description']),
        'applicationCategory' => 'HealthApplication',
        'operatingSystem' => 'Any',
        'browserRequirements' => 'Requires JavaScript',
        'inLanguage' => app()->getLocale(),
        'isAccessibleForFree' => true,
        'keywords' => $tool['keywords'],
        'offers' => ['@'.'type' => 'Offer', 'price' => '0', 'priceCurrency' => 'BDT'],
        'audience' => ['@'.'type' => 'EducationalAudience', 'educationalRole' => 'student'],
        'provider' => ['@'.'type' => 'EducationalOrganization', 'name' => setting('site_name', 'Smart Vision Academy'), 'url' => url('/')],
    ];
    $isScore = collect($form['fields'])->contains(fn ($f) => in_array($f['type'], ['item', 'check'], true));
@endphp

@push('head')
    <meta name="keywords" content="{{ $tool['keywords'] }}">
    <link rel="stylesheet" href="{{ asset('assets/site/mod-tools.css') }}?v={{ filemtime(public_path('assets/site/mod-tools.css')) }}">
    <script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush
@push('alpine')
    <script src="{{ asset('assets/site/mod-tools.js') }}?v={{ filemtime(public_path('assets/site/mod-tools.js')) }}" defer></script>
@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study Tools' => route('tools.index'), $tool['name'] => null], 'title' => $tool['name'], 'text' => $tool['summary']])

<section class="page-body">
    <div class="container tl-layout">
        <div class="tl-main">
            <div class="tl-calc" x-data="toolCalc" data-tool="{{ $slug }}" :class="rootClass"
                data-hint="{{ $isScore ? __('Answer every item to see the total.') : __('Fill in the boxes to see the result.') }}">
                <form class="tl-form" novalidate autocomplete="off" @input="run" @change="run" @submit.prevent="run">
                    <h2 class="tl-form-h">{{ __('Enter the values') }}</h2>
                    @foreach ($form['fields'] as $f)
                        @include('site.tools.parts.field', ['f' => $f])
                    @endforeach
                    <button type="reset" class="btn btn-outline btn-sm tl-reset" @click="clearSoon">{!! icon('refresh') !!} {{ __('Clear') }}</button>
                </form>

                <div class="tl-result" id="tl-result" :class="bandClass" aria-live="polite">
                    <p class="tl-res-k">{{ __('Result') }}</p>
                    <p class="tl-idle" x-show="idle" x-text="hint">{{ $isScore ? __('Answer every item to see the total.') : __('Fill in the boxes to see the result.') }}</p>
                    <div x-show="has" x-cloak>
                        <p class="tl-res-v"><b x-text="value"></b> <span x-text="unit"></span></p>
                        <p class="tl-res-label" x-text="label"></p>
                        <progress class="tl-progress" max="100" x-show="hasProgress" :value="progress"></progress>
                        <ul class="tl-res-lines">
                            <template x-for="l in lines"><li :class="l.c" x-text="l.t"></li></template>
                        </ul>
                    </div>
                    <p class="tl-error" x-show="hasError" x-cloak x-text="error"></p>
                </div>

                <a href="#tl-result" class="tl-mini" x-show="has" x-cloak :class="bandClass">
                    <span>{{ __('Result') }}</span><b x-text="value"></b> <small x-text="unit"></small>
                </a>
            </div>

            @if ($form['extra'])
                @include('site.tools.extra.'.$form['extra'])
            @endif

            <section class="tl-sec">
                <h2>{{ __('How it is calculated') }}</h2>
                <ul class="tl-formula">
                    @foreach ($form['formula'] as $line)<li>{{ __($line) }}</li>@endforeach
                </ul>
                @if ($form['source'])<p class="tl-source">{{ __('Reference:') }} {{ $form['source'] }}</p>@endif
            </section>

            <section class="tl-sec tl-why" lang="bn">
                <h2>কেন ও কখন ব্যবহার করবেন</h2>
                <p>{{ $form['why'] }}</p>
            </section>

            <div class="tl-note" role="note">
                {!! icon('alert') !!}
                <div>
                    <p>{{ __('For learning and practice only. Always follow the prescriber\'s order and your hospital protocol.') }}</p>
                    @unless (is_bn())<p lang="bn">শুধু শেখা ও অনুশীলনের জন্য। সবসময় ডাক্তারের লিখিত অর্ডার ও তোমার হাসপাতালের প্রোটোকল মেনে চলবে।</p>@endunless
                    <p class="tl-privacy">{{ __('Everything is calculated on your phone. Nothing you type is sent or saved.') }}</p>
                </div>
            </div>
        </div>

        <aside class="tl-aside">
            <h3>{{ __(\App\Support\ClinicalTools::GROUPS[$tool['group']]) }}</h3>
            <ul class="tl-mini-list">
                @foreach ($related as $r)
                    <li><a href="{{ route('tools.show', $r['slug']) }}">{!! icon($r['icon']) !!}<span>{{ __($r['name']) }}</span></a></li>
                @endforeach
            </ul>
            <a href="{{ route('tools.index') }}" class="btn btn-outline btn-block">{!! icon('grid') !!} {{ __('All study tools') }}</a>
        </aside>
    </div>
</section>
@endsection
