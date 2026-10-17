@extends('layouts.site')
@section('title', $q ? 'Search: '.$q : 'Search')
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Search' => null], 'title' => $q ? 'Results for "'.$q.'"' : 'Search the academy', 'text' => $q ? $total.' results' : 'Courses, books, tests, resources and notices.'])
<section class="page-body">
    <div class="container">
        <form method="GET" class="search-inline mb-3" style="max-width:680px"><input type="search" name="q" value="{{ $q }}" class="input" placeholder="Try BNMC, admission, NGO recruitment" autofocus><button class="btn btn-dark">{!! icon('search') !!} Search</button></form>
        @if ($results['courses']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-3">Courses</h2><div class="course-grid">@foreach ($results['courses'] as $c)@include('site.partials.course-card', ['course' => $c])@endforeach</div>@endif
        @if ($results['books']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">Books</h2><div class="book-grid">@foreach ($results['books'] as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>@endif
        @if ($results['exams']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">Tests</h2><div class="test-grid">@foreach ($results['exams'] as $e)@include('site.partials.test-card', ['exam' => $e, 'light' => true])@endforeach</div>@endif
        @if ($results['resources']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">Resources</h2><div class="res-grid">@foreach ($results['resources'] as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>@endif
        @if ($results['notices']->isNotEmpty())<h2 style="font-size:1.4rem" class="mt-4">Notices</h2><div class="notice-list">@foreach ($results['notices'] as $n)@include('site.partials.notice-row', ['notice' => $n])@endforeach</div>@endif
        @if ($q && ! $total)<div class="empty">{!! icon('search') !!}<h3>No results</h3><p>Try a shorter word, or browse <a href="{{ route('courses.index') }}">courses</a> and <a href="{{ route('books.index') }}">books</a>.</p></div>@endif
    </div>
</section>
@endsection
