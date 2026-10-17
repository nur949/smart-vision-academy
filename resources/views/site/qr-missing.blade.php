@extends('layouts.site')
@section('title', 'QR code not active')
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="page-body">
    <div class="container container-sm">
        <div class="empty">
            {!! icon('qr') !!}
            <h3>This QR code is not active right now</h3>
            <p>The material may be updating. Browse our free resources or contact us and we will send it to you.</p>
            <div style="display:flex;gap:.6rem;justify-content:center;flex-wrap:wrap">
                <a href="{{ route('resources.index') }}" class="btn btn-primary">Free resources</a>
                <a href="{{ route('contact') }}" class="btn btn-outline">Contact us</a>
            </div>
        </div>
    </div>
</section>
@endsection
