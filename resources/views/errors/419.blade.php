@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Page expired'))
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('clock') !!}<h3>{{ __('This page expired') }}</h3><p>{{ __('For your security, forms expire after a while. Go back, refresh the page and try again.') }}</p><a href="{{ url()->previous() }}" class="btn btn-primary">{{ __('Go back') }}</a></div></div></section>
@endsection
