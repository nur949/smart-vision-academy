@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('News and Activities'))
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['News and Activities' => null], 'title' => 'News and Activities', 'text' => 'Academy news, videos, events and social activities.'])
<section class="page-body"><div class="container">
<div class="blog-bar">
<a href="{{ route('news.index') }}" class="{{ $type ? '' : 'active' }}">{{ __('All') }}</a>
@foreach (\App\Models\Taxonomy::NEWS_TYPES as $k => $l)<a href="{{ route('news.index', ['type' => $k]) }}" class="{{ $type === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
</div>
@if ($upcoming->isNotEmpty() && ! $type)
<div class="sv-block sv-tint-b"><h2>{{ __('Upcoming events') }}</h2>@foreach ($upcoming as $e)<a href="{{ $e->url() }}" class="sv-event"><b>{{ local_date($e->event_at, 'd M') }}</b><span><strong>{{ $e->title }}</strong><small>{{ local_date($e->event_at, 'l, h:i A') }}@if ($e->venue) · {{ $e->venue }}@endif</small></span></a>@endforeach</div>
@endif
<div class="blog-grid">
@forelse ($posts as $p)
<a href="{{ $p->url() }}" class="blog-card"><span class="ph">@if ($p->image)<img src="{{ media($p->image) }}" alt="{{ $p->title }}" loading="lazy">@else<span class="sv-ph">{!! icon($p->type === 'video' ? 'play-circle' : ($p->type === 'event' ? 'calendar' : 'image')) !!}</span>@endif</span>
<span class="bd"><span class="meta"><span class="tg">{{ __($p->typeLabel()) }}</span><span>{{ local_date($p->event_at ?? $p->published_at ?? $p->created_at, 'd M Y') }}</span>@if ($p->isUpcoming())<span class="sv-status open">{{ __('Upcoming') }}</span>@endif</span><strong>{{ $p->title }}</strong><span class="ex">{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</span></span></a>
@empty<div class="empty">{!! icon('image') !!}<h3>{{ __('Nothing published yet') }}</h3></div>@endforelse
</div>
{{ $posts->links() }}
</div></section>
@endsection
