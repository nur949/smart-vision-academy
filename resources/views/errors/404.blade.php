@extends('layouts.site')
@section('title', 'Page not found')
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('compass') !!}<h3>We could not find that page</h3><p>The link may be old or mistyped.</p><div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap"><a href="{{ route('home') }}" class="btn btn-primary">Go home</a><a href="{{ route('courses.index') }}" class="btn btn-outline">Courses</a><a href="{{ route('books.index') }}" class="btn btn-outline">Books</a></div></div></div></section>
@endsection
