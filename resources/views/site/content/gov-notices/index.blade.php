@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Government notices for nurses'))
@section('description', __('Latest BNMC, DGNM, DGHS, BPSC and Ministry of Health notices for nurses and midwives, with links to the official source.'))
@include('site.content.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Government notices' => null], 'title' => 'Government notices', 'text' => 'Official notices from BNMC, DGNM, DGHS, BPSC and the Ministry of Health. Every item opens the original.'])
<section class="page-body"><div class="container">
    <div class="blog-bar">
        <a href="{{ route('govnotice.index') }}" class="{{ $source ? '' : 'active' }}">{{ __('All') }}</a>
        @foreach (\App\Models\GovNotice::SOURCES as $k => $l)<a href="{{ route('govnotice.index', ['source' => $k]) }}" class="{{ $source === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
    </div>

    <ul class="ct-notices">
        @forelse ($notices as $n)
            <li>
                <a href="{{ $n->url }}" target="_blank" rel="noopener nofollow" class="ct-notice">
                    <span class="ct-notice-src">{{ __($n->sourceLabel()) }}</span>
                    <span class="ct-notice-main">
                        <strong>{{ $n->title }}</strong>
                        <small class="muted">@if ($n->published_on){{ local_date($n->published_on, 'd M Y') }} · @endif{{ parse_url($n->url, PHP_URL_HOST) }}</small>
                    </span>
                    {!! icon('external', 'ct-notice-go') !!}
                </a>
            </li>
        @empty
            <li class="empty">{!! icon('bell') !!}<h3>{{ __('No notices yet') }}</h3></li>
        @endforelse
    </ul>
    {{ $notices->links() }}

    <p class="ct-disclaimer muted small">{!! icon('alert') !!} {{ __('Links open the official websites. We only list the title and date; the official notice is always the final word.') }}</p>
</div></section>
@endsection
