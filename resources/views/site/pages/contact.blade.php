@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Contact us'))

@php
    // Every channel the Academy runs, each with a QR code drawn from the link so it always matches.
    $channels = collect([
        ['whatsapp_coaching_link', 'whatsapp', 'Coaching on WhatsApp'],
        ['facebook_coaching', 'facebook', 'Coaching Facebook page'],
        ['facebook', 'facebook', 'Smart Vision Academy on Facebook'],
        ['youtube', 'youtube', 'YouTube channel'],
        ['whatsapp_publications_link', 'whatsapp', 'Publications on WhatsApp'],
        ['facebook_publications', 'facebook', 'Publications Facebook page'],
        ['whatsapp_admin_link', 'whatsapp', 'Office WhatsApp'],
        ['facebook_group', 'users', 'Facebook group'],
    ])->filter(fn ($c) => filled(setting($c[0])) && ! in_array(rtrim(setting($c[0]), '/'), ['https://www.facebook.com', 'https://www.youtube.com'], true));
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
                @if (setting('phone_2'))<div class="ct-line"><span class="ic">{!! icon('book') !!}</span><div><small>{{ __('Book orders') }}</small><a href="{{ phone_href(setting('phone_2')) }}">{{ phone_display(setting('phone_2')) }}</a></div></div>@endif
                @if (setting('phone'))<div class="ct-line"><span class="ic">{!! icon('phone') !!}</span><div><small>{{ __('Mobile number') }}</small><a href="{{ phone_href(setting('phone')) }}">{{ phone_display(setting('phone')) }}</a>@if (setting('phone_2'))<a href="{{ phone_href(setting('phone_2')) }}">{{ phone_display(setting('phone_2')) }}</a>@endif</div></div>@endif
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

@if ($channels->isNotEmpty())
    <section class="ct-qr-sec">
        <div class="container">
            <div class="ml-head"><h2>{{ __('Scan to connect') }}</h2><p>{{ __('Open your phone camera and point it at a code, or tap it.') }}</p></div>
            <div class="ct-qr-grid">
                @foreach ($channels as [$key, $ic, $label])
                    <a href="{{ setting($key) }}" target="_blank" rel="noopener" class="ct-qr">
                        <img src="{{ \App\Support\QrMaker::dataUri(setting($key), 220) }}" alt="{{ __('QR code: :name', ['name' => __($label)]) }}" width="140" height="140" loading="lazy">
                        <span>{!! icon($ic) !!} {{ __($label) }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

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
