@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('QR code not active'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="page-body">
    <div class="container container-sm">
        <div class="empty">
            {!! icon('qr') !!}
            <h3>{{ __('This QR code is not active right now') }}</h3>
            <p>{{ __('The material may be updating. Browse our free resources or contact us and we will send it to you.') }}</p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap">
                <a href="{{ route('resources.index') }}" class="btn btn-primary">{{ __('Free resources') }}</a>
                <a href="{{ route('contact') }}" class="btn btn-outline">{{ __('Contact us') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
