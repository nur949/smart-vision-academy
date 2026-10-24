@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', __('Track your order'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Track order' => null], 'title' => 'Track your *book order*', 'text' => 'Enter the Order ID and the mobile number used at checkout.'])

<section class="page-body">
    <div class="container container-sm">
        <form method="GET" class="form-card">
            <div class="form-row">
                <div class="field"><label for="order">{{ __('Order ID') }}</label><input class="input" id="order" name="order" value="{{ request('order') }}" placeholder="SVA-26-00012" required style="text-transform:uppercase"></div>
                <div class="field"><label for="phone">{{ __('Mobile number') }}</label><input class="input" id="phone" name="phone" value="{{ request('phone') }}" placeholder="01XXXXXXXXX" required inputmode="tel"></div>
            </div>
            <button class="btn btn-primary">{!! icon('search') !!} {{ __('Track') }}</button>
        </form>

        @if ($searched)
            @if (! $order)
                <div class="alert alert-error mt-3">{{ __('No order found with that Order ID and mobile number.') }}</div>
            @else
                <div class="form-card mt-3">
                    <div style="display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap">
                        <div><span class="muted small">{{ __('Order') }}</span><div class="order-id" style="font-size:1.1rem;margin:0">{{ $order->order_no }}</div></div>
                        <div style="text-align:right"><span class="muted small">{{ __('Placed') }}</span><div><strong style="color:var(--ink)">{{ local_date($order->created_at, 'd M Y, h:i A') }}</strong></div></div>
                    </div>
                    @if (in_array($order->status, ['cancelled', 'returned']))
                        <div class="alert alert-error mt-2">{{ __('This order is :s.', ['s' => __($order->statusLabel())]) }}</div>
                    @else
                        <div class="track-steps">
                            @foreach ($order->steps() as $s)
                                <div class="track-step {{ $s['done'] ? 'done' : '' }}"><span class="dot">{!! icon($s['done'] ? 'check' : 'clock') !!}</span>{{ __($s['label']) }}</div>
                            @endforeach
                        </div>
                    @endif
                    @if ($order->tracking_no)<div class="alert alert-info">{{ __('Courier') }}: <strong>{{ $order->courier }}</strong>, {{ __('tracking number') }} <strong>{{ $order->tracking_no }}</strong>@if ($t = \App\Support\Couriers::trackingUrl($order->courier, $order->tracking_no))<br><a href="{{ $t }}" target="_blank" rel="noopener">{{ __('Track on the :c website', ['c' => $order->courier]) }}</a>@endif</div>@endif
                    <div class="sum-row"><span>{{ __('Payment') }}</span><span>{{ $order->paymentMethodName() }} · {{ __($order->paymentLabel()) }}</span></div>
                    @foreach ($order->items as $i)<div class="sum-row"><span>{{ $i->title }}&nbsp;×&nbsp;{{ $i->quantity }}</span><span>{{ money($i->total) }}</span></div>@endforeach
                    <div class="sum-row total"><span>{{ __('Total') }}</span><span>{{ money($order->total) }}</span></div>
                    <a href="{{ route('orders.invoice', [$order->order_no, 'phone' => $order->phone]) }}" class="btn btn-outline mt-2" target="_blank" rel="noopener">{!! icon('printer') !!} {{ __('Invoice') }}</a>
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
