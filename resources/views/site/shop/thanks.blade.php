@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', __('Order received'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="page-body">
    <div class="container">
        <div class="order-success form-card">
            <div class="big-icon">{!! icon('check-circle') !!}</div>
            <h1 style="font-size:2rem">{{ __('Thank you, :name', ['name' => $order->name]) }}</h1>
            <p class="muted">{{ __('Your order has been received. Keep this Order ID to track it.') }}</p>
            <div class="order-id">{{ $order->order_no }}</div>
            <div class="sum-row"><span>{{ __('Total') }}</span><strong>{{ money($order->total) }}</strong></div>
            <div class="sum-row"><span>{{ __('Payment') }}</span><span>{{ $order->paymentMethodName() }} · {{ __($order->paymentLabel()) }}</span></div>
            <div class="sum-row"><span>{{ __('Deliver to') }}</span><span>{{ $order->district }}</span></div>
            <div class="alert alert-info mt-2 small" style="text-align:left">
                @if ($order->payment_method === 'sslcommerz' && $order->payment_status !== 'verified')
                    {{ __('Your order is saved but not paid yet.') }} <a href="{{ route('payment.order', $order->order_no) }}"><strong>{{ __('Pay online now') }}</strong></a>
                @elseif ($order->payment_method === 'sslcommerz')
                    {{ __('Payment received online. We will pack and ship your books.') }}
                @elseif ($order->payment_method === 'cod')
                    {{ __('We will call :p to confirm, then ship. Pay the courier in cash on delivery.', ['p' => $order->phone]) }}
                @else
                    {{ __('We will verify your payment (:t), confirm the order and ship it.', ['t' => $order->transaction_id ?: __('details pending')]) }}
                @endif
            </div>
            <div style="display:flex;gap:.7rem;justify-content:center;flex-wrap:wrap" class="mt-2">
                <a href="{{ route('orders.track', ['order' => $order->order_no, 'phone' => $order->phone]) }}" class="btn btn-primary">{!! icon('truck') !!} {{ __('Track order') }}</a>
                <a href="{{ route('orders.invoice', $order->order_no) }}" class="btn btn-outline" target="_blank" rel="noopener">{!! icon('printer') !!} {{ __('Invoice') }}</a>
                <a href="{{ route('books.index') }}" class="btn btn-outline">{{ __('Keep shopping') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
