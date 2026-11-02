@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $affair->title)
@section('description', $affair->excerpt)
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['GK Affairs' => route('gk.index'), $affair->title => null], 'title' => $affair->title, 'text' => $affair->excerpt])
<section class="page-body"><div class="container detail-layout">
<article>
<div class="sv-byline">@if ($affair->categoryLabel())<span class="tag tag-teal">{{ __($affair->categoryLabel()) }}</span>@endif<span>{!! icon('calendar') !!} {{ local_date($affair->affair_date, 'd M Y') }}</span></div>
@if ($affair->body)<div class="prose">{!! $affair->body !!}</div>@elseif ($affair->excerpt)<div class="prose"><p>{{ $affair->excerpt }}</p></div>@endif
@if ($affair->source)<p class="muted small mt-3">{{ __('Source:') }} @if ($affair->source_url)<a href="{{ $affair->source_url }}" target="_blank" rel="noopener">{{ $affair->source }}</a>@else{{ $affair->source }}@endif</p>@endif
<div class="sv-share mt-3"><span class="muted small">{{ __('Share:') }}</span> <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}" target="_blank" rel="noopener">Facebook</a> <a href="https://wa.me/?text={{ urlencode($affair->title.' '.url()->current()) }}" target="_blank" rel="noopener">WhatsApp</a></div>
</article>
<aside>@foreach ($more as $m)<a href="{{ $m->url() }}" class="res-card mt-2"><span class="res-icon">{!! icon('book') !!}</span><span>@if ($m->categoryLabel())<span class="tag tag-teal">{{ __($m->categoryLabel()) }}</span>@endif<h3>{{ $m->title }}</h3><small class="muted">{{ local_date($m->affair_date, 'd M Y') }}</small></span></a>@endforeach
<a href="{{ route('gk.index') }}" class="btn btn-outline btn-block mt-2">{{ __('All GK Affairs') }}</a></aside>
</div></section>
@endsection
