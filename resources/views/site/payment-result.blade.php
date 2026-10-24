@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Payment'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="tl-body">
    <div class="container" style="max-width:560px">
        <div class="tb-buy" style="text-align:center;padding:34px 26px">
            <h1 style="font-size:1.6rem;margin:0 0 10px">{{ $payment->status === 'cancelled' ? __('Payment cancelled') : __('Payment not completed') }}</h1>
            <p style="color:var(--t-muted);margin:0 0 20px">{{ $msg }}</p>
            <p style="margin:0 0 22px;font-size:.92rem">{{ __('Reference') }}: <code>{{ $payment->tran_id }}</code> · {{ money($payment->amount) }}</p>
            <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
                <a href="{{ $retry }}" class="tbtn tbtn-green">{{ __('Try again') }}</a>
                <a href="{{ route('contact') }}" class="tbtn tbtn-ghostdark">{{ __('Contact us') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
