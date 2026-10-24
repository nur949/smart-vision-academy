@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $post->title)
@section('description', $post->excerpt)
@section('og_image', media($post->image) ?? '')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['News and Activities' => route('news.index'), $post->title => null], 'title' => $post->title, 'text' => $post->excerpt])
<section class="page-body"><div class="container detail-layout">
<article>
<div class="sv-byline"><span class="tag tag-teal">{{ __($post->typeLabel()) }}</span><span>{!! icon('calendar') !!} {{ local_date($post->published_at ?? $post->created_at, 'd M Y') }}</span></div>
@if ($post->type === 'event' && $post->event_at)<dl class="sv-factgrid"><div><dt>{{ __('Date') }}</dt><dd>{{ local_date($post->event_at, 'l, d M Y, h:i A') }}</dd></div>@if ($post->venue)<div><dt>{{ __('Venue') }}</dt><dd>{{ $post->venue }}</dd></div>@endif<div><dt>{{ __('Status') }}</dt><dd>{{ $post->isUpcoming() ? __('Upcoming') : __('Held') }}</dd></div></dl>@endif
@if ($post->image)<img src="{{ media($post->image) }}" alt="{{ $post->title }}" style="border-radius:14px;margin-bottom:1.2rem">@endif
@if ($post->video_url && video_embed($post->video_url))<div class="video-frame mb-3"><iframe src="{{ video_embed($post->video_url) }}" title="{{ $post->title }}" allowfullscreen loading="lazy"></iframe></div>@endif
<div class="prose">{!! $post->body !!}</div>
@if ($post->gallery)<div class="sv-gallery">@foreach ($post->gallery as $g)<figure><img src="{{ media(is_array($g) ? ($g['value'] ?? '') : $g) }}" alt="{{ is_array($g) ? ($g['label'] ?? '') : '' }}" loading="lazy">@if (is_array($g) && ! empty($g['label']))<figcaption>{{ $g['label'] }}</figcaption>@endif</figure>@endforeach</div>@endif
@if ($post->isUpcoming() && $post->registration_url)<a href="{{ $post->registration_url }}" class="btn btn-primary mt-3" target="_blank" rel="noopener">{{ __('Register for this event') }}</a>@endif
<div class="sv-share mt-3"><span class="muted small">{{ __('Share:') }}</span> <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener">Facebook</a> <a href="https://wa.me/?text={{ urlencode($post->title.' '.url()->current()) }}" target="_blank" rel="noopener">WhatsApp</a></div>
</article>
<aside>@foreach ($more as $m)<a href="{{ $m->url() }}" class="res-card mt-2"><span class="res-icon">{!! icon('image') !!}</span><span><span class="tag tag-teal">{{ __($m->typeLabel()) }}</span><h3>{{ $m->title }}</h3></span></a>@endforeach
<a href="{{ route('news.index') }}" class="btn btn-outline btn-block mt-2">{{ __('All news and activities') }}</a></aside>
</div></section>
@endsection
