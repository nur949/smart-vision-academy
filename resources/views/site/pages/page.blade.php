@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: $page->excerpt)

@section('content')
@include('site.partials.page-hero', ['crumbs' => [$page->title => null], 'title' => $page->title, 'text' => $page->excerpt])
<section class="page-body">
    <div class="container container-sm">
        @if ($page->image)<img src="{{ media($page->image) }}" alt="{{ $page->title }}" style="border-radius:22px;margin-bottom:1.6rem">@endif
        <div class="prose">{!! $page->body !!}</div>
        <p class="small muted mt-3">{{ __('Last updated :date', ['date' => local_date($page->updated_at)]) }}</p>
    </div>
</section>
@endsection
