@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('GK Affairs'))
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['GK Affairs' => null], 'title' => 'GK Affairs', 'text' => 'Daily general knowledge and current affairs for nursing and health job preparation.'])
<section class="page-body"><div class="container">
<div class="blog-bar">
<a href="{{ route('gk.index') }}" class="{{ $category ? '' : 'active' }}">{{ __('All') }}</a>
@foreach (\App\Models\GkAffair::CATEGORIES as $k => $l)<a href="{{ route('gk.index', ['category' => $k]) }}" class="{{ $category === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
</div>
<div class="gk-list">
@forelse ($items as $it)
<a href="{{ $it->url() }}" class="gk-item">
<span class="gk-date"><b>{{ local_date($it->affair_date, 'd') }}</b><small>{{ local_date($it->affair_date, 'M Y') }}</small></span>
<span class="gk-main">
<span class="gk-meta">
@if ($it->categoryLabel())<span class="tg">{{ __($it->categoryLabel()) }}</span>@endif
@if ($it->source)<span class="gk-src">{{ $it->source }}</span>@endif
</span>
<strong>{{ $it->title }}</strong>
@if ($it->excerpt)<span class="ex">{{ \Illuminate\Support\Str::limit($it->excerpt, 150) }}</span>@endif
</span>
{!! icon('chevron-right', 'gk-go') !!}
</a>
@empty<div class="empty">{!! icon('book') !!}<h3>{{ __('Nothing published yet') }}</h3></div>@endforelse
</div>
{{ $items->links() }}
</div></section>
@endsection
