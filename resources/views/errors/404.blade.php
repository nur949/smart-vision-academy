@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Page not found'))
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('compass') !!}<h3>{{ __('We could not find that page') }}</h3><p>{{ __('The link may be old or mistyped.') }}</p><div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap"><a href="{{ route('home') }}" class="btn btn-primary">{{ __('Go home') }}</a><a href="{{ route('courses.index') }}" class="btn btn-outline">{{ __('Courses') }}</a><a href="{{ route('books.index') }}" class="btn btn-outline">{{ __('Books') }}</a></div></div></div></section>
@endsection
