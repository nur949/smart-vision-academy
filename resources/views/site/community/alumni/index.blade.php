@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Where our students are now'))
@section('description', __(setting('alumni_intro', 'Nurses and midwives who prepared with us, and where they work today.')))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@if ($filtered)
@push('robots')<meta name="robots" content="noindex, follow">@endpush
@endif
@php
    $submissions = (string) setting('alumni_submissions', '1') === '1';
    $countries = collect($overview['countries']);
    $home = $countries->firstWhere('abroad', false);
    $abroad = $countries->where('abroad', true)->values();
    $max = max(1, (int) $countries->max('count'));
@endphp
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Alumni' => null], 'title' => 'Where our students *are now*', 'text' => setting('alumni_intro', 'Nurses and midwives who prepared with us, and where they work today.')])
<section class="page-body"><div class="container">

@if ($overview['total'] === 0)
    <div class="cm-alumni-empty">
        <div class="cm-alumni-empty-t">
            {!! icon('globe') !!}
            <h2>{{ __('We are collecting our alumni stories') }}</h2>
            <p>{{ __('Smart Vision students now work in government hospitals, medical college hospitals and hospitals abroad. We list only real people who agree to be shown, so this page fills up as former students send their details.') }}</p>
            <p>{{ __('Did you prepare with us? Tell us where you work now. It takes two minutes and helps the next batch see what is possible.') }}</p>
        </div>
        @if ($submissions)
            @include('site.community.alumni.form')
        @endif
    </div>
@else
    <div class="cm-geo">
        <div class="cm-geo-sum">
            <p><b>{{ num($overview['total']) }}</b> {{ __('former students listed') }}</p>
            @if ($overview['abroad'])<p><b>{{ num($overview['abroad']) }}</b> {{ __('working abroad') }}</p>@endif
            <p><b>{{ num(count($overview['countries'])) }}</b> {{ trans_choice('country|countries', count($overview['countries'])) }}</p>
        </div>
        <div class="cm-geo-cols">
            @if ($home)
                <div class="cm-geo-col">
                    <h2 class="cm-h3">{!! icon('map-pin') !!} {{ __('In Bangladesh') }}</h2>
                    <a href="{{ route('alumni.index', ['country' => $home['name']]) }}" class="cm-geo-row {{ $country === $home['name'] ? 'active' : '' }}">
                        <span>{{ __('All of Bangladesh') }}</span><b>{{ num($home['count']) }}</b>
                        <i style="--w: {{ round($home['count'] / $max * 100) }}%"></i>
                    </a>
                    @foreach ($home['cities'] as $city => $n)
                        <div class="cm-geo-row is-sub"><span>{{ __($city) }}</span><b>{{ num($n) }}</b></div>
                    @endforeach
                </div>
            @endif
            @if ($abroad->isNotEmpty())
                <div class="cm-geo-col">
                    <h2 class="cm-h3">{!! icon('plane') !!} {{ __('Abroad') }}</h2>
                    @foreach ($abroad as $c)
                        <a href="{{ route('alumni.index', ['country' => $c['name']]) }}" class="cm-geo-row {{ $country === $c['name'] ? 'active' : '' }}">
                            <span>{{ __($c['name']) }}@if ($c['cities'])<small>{{ collect($c['cities'])->keys()->take(3)->map(fn ($x) => __($x))->implode(', ') }}</small>@endif</span><b>{{ num($c['count']) }}</b>
                            <i style="--w: {{ round($c['count'] / $max * 100) }}%"></i>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <form method="GET" action="{{ route('alumni.index') }}" class="cm-filter">
        <div class="field">
            <label for="af-country">{{ __('Country') }}</label>
            <select class="select" id="af-country" name="country">
                <option value="">{{ __('All countries') }}</option>
                @foreach ($countries as $c)<option value="{{ $c['name'] }}" @selected($country === $c['name'])>{{ __($c['name']) }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="af-inst">{{ __('Institution') }}</label>
            <select class="select" id="af-inst" name="institution">
                <option value="">{{ __('All institutions') }}</option>
                @foreach ($overview['institutions'] as $i)<option value="{{ $i }}" @selected($institution === $i)>{{ $i }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="af-year">{{ __('Year passed') }}</label>
            <select class="select" id="af-year" name="year">
                <option value="">{{ __('Any year') }}</option>
                @foreach ($overview['years'] as $y)<option value="{{ $y }}" @selected($year === (int) $y)>{{ num($y) }}</option>@endforeach
            </select>
        </div>
        <div class="cm-filter-go">
            <button class="btn btn-primary">{!! icon('filter') !!} {{ __('Show') }}</button>
            @if ($filtered)<a href="{{ route('alumni.index') }}" class="btn btn-outline">{{ __('Clear') }}</a>@endif
        </div>
    </form>

    @if ($alumni->isEmpty())
        <div class="empty">{!! icon('users') !!}<h3>{{ __('Nobody listed for this filter yet') }}</h3></div>
    @else
        <div class="cm-alumni">
            @foreach ($alumni as $a)
                <article class="cm-al">
                    <div class="cm-al-ph">
                        @if ($a->photo)<img src="{{ media($a->photo) }}" alt="{{ $a->name }}" loading="lazy" width="96" height="96">@else<span aria-hidden="true">{{ initials($a->name) }}</span>@endif
                    </div>
                    <div class="cm-al-t">
                        <h3>{{ $a->name }}</h3>
                        @if ($a->current_position)<p class="cm-al-pos">{{ $a->current_position }}</p>@endif
                        @if ($a->institution)<p class="cm-al-inst">{{ $a->institution }}</p>@endif
                        <p class="cm-al-meta">
                            @if ($a->place()){!! icon('map-pin') !!} {{ $a->place() }}@endif
                            @if ($a->exam_passed || $a->passing_year)<span>{{ $a->exam_passed }}@if ($a->passing_year) {{ num($a->passing_year) }}@endif</span>@endif
                        </p>
                        @if ($a->quote)<blockquote>{{ $a->quote }}</blockquote>@endif
                    </div>
                </article>
            @endforeach
        </div>
        {{ $alumni->links() }}
    @endif

    @if ($submissions)
        <div class="cm-alumni-add">
            <div>
                <h2>{{ __('Studied with us? Add yourself') }}</h2>
                <p class="cm-muted">{{ __('We check every entry before it goes live. Your mobile number is never shown.') }}</p>
            </div>
            @include('site.community.alumni.form')
        </div>
    @endif
@endif
</div></section>
@endsection
