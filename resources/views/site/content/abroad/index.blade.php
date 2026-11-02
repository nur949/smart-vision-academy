@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Nursing jobs abroad: country guides'))
@section('description', __('Licensing exams, documents and steps for Bangladeshi nurses who want to work in Saudi Arabia, the UK, UAE, Qatar, the USA and Australia.'))
@include('site.content.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Abroad guide' => null], 'title' => 'Work abroad as a nurse', 'text' => 'Which exam, which documents and what order to do things in, country by country.'])
<section class="page-body"><div class="container">
    <div class="ct-countries">
        @forelse ($guides as $g)
            <a href="{{ $g->url() }}" class="ct-country">
                <span class="ct-country-head">
                    @if ($g->flag)<img src="{{ media($g->flag) }}" alt="" width="40" height="28" loading="lazy">@else<span class="ct-flag-ph">{!! icon('globe') !!}</span>@endif
                    <strong>{{ $g->country }}</strong>
                </span>
                <span class="ct-country-title">{{ $g->title }}</span>
                @if ($g->summary)<span class="ct-post-ex">{{ \Illuminate\Support\Str::limit($g->summary, 150) }}</span>@endif
                @if ($g->exams)<span class="ct-chips">@foreach (array_slice($g->exams, 0, 4) as $ex)<span>{{ \Illuminate\Support\Str::before($ex, ':') }}</span>@endforeach</span>@endif
                <span class="ct-more">{{ __('Read the guide') }} {!! icon('arrow-right') !!}</span>
            </a>
        @empty
            <div class="empty">{!! icon('plane') !!}<h3>{{ __('Guides coming soon') }}</h3></div>
        @endforelse
    </div>
    <p class="ct-disclaimer muted small">{!! icon('alert') !!} {{ __('Rules, scores and fees change. Use the official links in each guide to confirm before you pay or apply.') }}</p>
</div></section>
@endsection
