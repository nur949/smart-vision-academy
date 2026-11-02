@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('You are offline'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Offline' => null], 'title' => 'You are *offline*', 'text' => 'No internet right now. Lecture sheets you saved for offline are still here.'])

<section class="page-body">
    <div class="container container-sm">
        <div class="offline-box">
            <h2>{{ __('Saved for offline') }}</h2>
            <ul class="offline-list" data-offline-list></ul>
            <p class="offline-empty" data-offline-empty>{{ __('Nothing saved yet. Open a lesson and press "Save offline" next to a lecture sheet to read it later without internet.') }}</p>
            <a href="{{ url()->current() === route('offline') ? route('home') : url()->current() }}" class="btn btn-primary">{!! icon('refresh') !!} {{ __('Try again') }}</a>
        </div>
    </div>
</section>
@endsection
