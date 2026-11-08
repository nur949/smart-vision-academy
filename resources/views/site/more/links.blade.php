@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Official Links and QR'))
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Official Links and QR' => null], 'title' => 'Official Links and QR', 'text' => 'Verified Smart Vision channels. QR codes use permanent website links, so they keep working if a channel changes.'])
<section class="page-body"><div class="container">
@if ($links->isEmpty())
    <div class="empty">{!! icon('link') !!}<h3>{{ __('No channels published yet') }}</h3></div>
@else
    <p class="ol-hint">{!! icon('scan') !!} {{ __('Scan a code with your phone camera, or tap Open link. Only these links are official.') }}</p>
    <div class="ol-grid">
        @foreach ($links as $l)
            @php $permanent = $l->permanentUrl(); @endphp
            <article class="ol-card">
                <a href="{{ $permanent }}" target="_blank" rel="noopener" class="ol-qr" aria-label="{{ __('Open :name', ['name' => $l->name]) }}">
                    <img src="{{ \App\Support\QrMaker::dataUri($permanent, 260, true) }}" alt="{{ __('QR code: :name', ['name' => $l->name]) }}" width="148" height="148" loading="lazy">
                    <span class="ol-qr-ic">{!! icon($l->icon ?: 'link') !!}</span>
                </a>
                <div class="ol-body">
                    <h2>{{ $l->name }}</h2>
                    @if ($l->purpose)<p>{{ $l->purpose }}</p>@endif
                    <code>{{ preg_replace('#^https?://#', '', $permanent) }}</code>
                    <div class="ol-act">
                        <a href="{{ $permanent }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">{!! icon('arrow-up-right') !!} {{ __('Open link') }}</a>
                        <button type="button" class="btn btn-outline btn-sm" data-copy="{{ $permanent }}">{{ __('Copy link') }}</button>
                        <a href="{{ route('links.qr', $l->slug) }}" class="btn btn-outline btn-sm" aria-label="{{ __('Download QR') }}: {{ $l->name }}">{!! icon('download') !!} {{ __('QR') }}</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
@endif
@if ($branches->isNotEmpty())
<div class="ml-head mt-4"><h2>{{ __('Branches') }}</h2></div>
<div class="sv-branches">@foreach ($branches as $b)@include('site.more.branch-card', ['branch' => $b])@endforeach</div>
@endif
</div></section>
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}">document.querySelectorAll('[data-copy]').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard&&navigator.clipboard.writeText(b.dataset.copy).then(function(){b.textContent=@js(__('Copied'));});});});</script>@endpush
