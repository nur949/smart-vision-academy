@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Too many requests'))
@section('content')
<section class="page-body"><div class="container container-sm"><div class="empty">{!! icon('timer') !!}<h3>{{ __('Please slow down') }}</h3><p>{{ __('Too many attempts from your connection. Wait a minute and try again.') }}</p><a href="{{ route('home') }}" class="btn btn-primary">{{ __('Go home') }}</a></div></div></section>
@endsection
