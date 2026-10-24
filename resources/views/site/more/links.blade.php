@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Official Links and QR'))
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Official Links and QR' => null], 'title' => 'Official Links and QR', 'text' => 'Verified Smart Vision channels. QR codes use permanent website links, so they keep working if a channel changes.'])
<section class="page-body"><div class="container">
<div class="sv-links">
@forelse ($links as $l)
<article class="sv-link">
<span class="sv-ic">{!! icon($l->icon ?: 'link') !!}</span>
<div class="sv-link-body"><h2>{{ $l->name }}</h2>@if ($l->purpose)<p>{{ $l->purpose }}</p>@endif<code>{{ $l->permanentUrl() }}</code></div>
<div class="sv-link-act">
<a href="{{ $l->permanentUrl() }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">{{ __('Open link') }}</a>
<button type="button" class="btn btn-outline btn-sm" data-copy="{{ $l->permanentUrl() }}">{{ __('Copy link') }}</button>
<a href="{{ route('links.qr', $l->slug) }}" class="btn btn-outline btn-sm">{{ __('Download QR') }}</a>
</div>
</article>
@empty<div class="empty">{!! icon('link') !!}<h3>{{ __('No channels published yet') }}</h3></div>@endforelse
</div>
@if ($branches->isNotEmpty())
<div class="ml-head mt-4"><h2>{{ __('Branches') }}</h2></div>
<div class="sv-branches">@foreach ($branches as $b)@include('site.more.branch-card', ['branch' => $b])@endforeach</div>
@endif
</div></section>
@endsection
@push('scripts')<script nonce="{{ $cspNonce ?? '' }}">document.querySelectorAll('[data-copy]').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard&&navigator.clipboard.writeText(b.dataset.copy).then(function(){b.textContent=@js(__('Copied'));});});});</script>@endpush
