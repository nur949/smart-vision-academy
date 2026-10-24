@extends('layouts.site')
@section('body_class', 'pg-search')
@section('title', $q ? __('Search: :q', ['q' => $q]) : __('Search'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Search' => null], 'title' => $q ? __('Results for ":q"', ['q' => $q]) : 'Search the academy', 'text' => $q ? __(':n results', ['n' => num($total)]) : 'Courses, books, tests, resources and notices.'])
<section class="page-body">
    <div class="container">
        <form method="GET" class="search-inline mb-3" style="max-width:680px"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Try BNMC, admission, NGO recruitment') }}" autofocus><button class="btn btn-dark">{!! icon('search') !!} {{ __('Search') }}</button></form>
        @if ($results['courses']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-3">{{ __('Courses') }}</h2><div class="course-grid">@foreach ($results['courses'] as $c)@include('site.partials.course-card', ['course' => $c])@endforeach</div>@endif
        @if ($results['books']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">{{ __('Books') }}</h2><div class="book-grid">@foreach ($results['books'] as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>@endif
        @if ($results['exams']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">{{ __('Tests') }}</h2><div class="test-grid">@foreach ($results['exams'] as $e)@include('site.partials.test-card', ['exam' => $e, 'light' => true])@endforeach</div>@endif
        @if ($results['resources']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">{{ __('Resources') }}</h2><div class="res-grid">@foreach ($results['resources'] as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>@endif
        @if ($results['notices']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">{{ __('Notices') }}</h2><div class="notice-list">@foreach ($results['notices'] as $n)@include('site.partials.notice-row', ['notice' => $n])@endforeach</div>@endif
        @if ($q && ! $total)<div class="empty">{!! icon('search') !!}<h3>{{ __('No results') }}</h3><p>{!! __('Try a shorter word, or browse :courses and :books.', ['courses' => '<a href="'.e(route('courses.index')).'">'.e(mb_strtolower(__('Courses'))).'</a>', 'books' => '<a href="'.e(route('books.index')).'">'.e(mb_strtolower(__('Books'))).'</a>']) !!}</p></div>@endif
    </div>
</section>
@endsection
