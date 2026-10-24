@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Contact us'))

@php
    $depts = [
        ['Admission and courses', setting('email_coaching'), 'graduation'], ['Books and orders', setting('email_publications'), 'book'],
        ['Student support', setting('email_support'), 'headset'], ['General inquiries', setting('email_info'), 'mail'],
    ];
@endphp

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Contact' => null], 'title' => setting('contact_title_plain', 'Contact us')])

<section class="ct-sec">
    <div class="container">
        <div class="ct-box">
            <div class="ct-info">
                <p class="ct-small">{{ __('Get in touch') }}</p>
                @if (setting('email'))<div class="ct-line"><span class="ic">{!! icon('mail') !!}</span><div><small>{{ __('Email us') }}</small><a href="mailto:{{ setting('email') }}">{{ setting('email') }}</a></div></div>@endif
                @if (setting('phone'))<div class="ct-line"><span class="ic">{!! icon('phone') !!}</span><div><small>{{ __('Mobile number') }}</small><a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone')) }}">{{ setting('phone') }}</a>@if (setting('phone_2'))<a href="tel:{{ preg_replace('/[^\d+]/', '', setting('phone_2')) }}">{{ setting('phone_2') }}</a>@endif</div></div>@endif
                @if (setting('whatsapp'))<div class="ct-line"><span class="ic">{!! icon('whatsapp') !!}</span><div><small>WhatsApp</small><a href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp')) }}" target="_blank" rel="noopener">{{ __('Chat with us') }}</a></div></div>@endif
                @if (setting('address'))<div class="ct-line"><span class="ic">{!! icon('map-pin') !!}</span><div><small>{{ __('Visit') }}</small><b>{{ setting('address') }}</b>@if (setting('office_hours'))<span>{{ __(setting('office_hours')) }}</span>@endif</div></div>@endif
                <div class="ct-social">
                    <p class="ct-small">{{ __('Connect with us:') }}</p>
                    <div>
                        @foreach (['facebook' => 'facebook', 'youtube' => 'youtube', 'linkedin' => 'linkedin'] as $key => $ic)
                            @if (setting($key))<a href="{{ setting($key) }}" target="_blank" rel="noopener" aria-label="{{ ucfirst($key) }}">{!! icon($ic) !!}</a>@endif
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="ct-form">
                @include('site.pages.inquiry-form', ['heading' => __('Send us a message')])
            </div>
        </div>

        <div class="ct-depts">
            @foreach ($depts as [$label, $mail, $ic])
                @if ($mail)<a href="mailto:{{ $mail }}" class="ct-dept"><span class="ic">{!! icon($ic) !!}</span><span><strong>{{ __($label) }}</strong><small>{{ $mail }}</small></span></a>@endif
            @endforeach
        </div>
    </div>
</section>

@if (setting('map_embed'))
    <section class="ct-map"><div class="container"><div class="map-frame"><iframe src="{{ setting('map_embed') }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ __('Map') }}"></iframe></div></div></section>
@endif

@if ($faqs->isNotEmpty())
    <section class="ml-sec ml-grey">
        <div class="container container-sm">
            <div class="ml-head"><h2>{{ __('Frequently asked questions') }}</h2></div>
            <div class="faq-list">@foreach ($faqs as $f)<details><summary>{{ $f->question }} {!! icon('plus') !!}</summary><div class="answer">{!! nl2br(e($f->answer)) !!}</div></details>@endforeach</div>
        </div>
    </section>
@endif
@if (($branches = \App\Models\Branch::active()->ordered()->get())->isNotEmpty())
<section class="page-body"><div class="container">
    <div class="ml-head"><h2>{{ __('Our branches') }}</h2></div>
    <div class="sv-branches">@foreach ($branches as $b)@include('site.more.branch-card', ['branch' => $b])@endforeach</div>
</div></section>
@endif
@endsection
