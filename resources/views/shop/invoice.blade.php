<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Invoice :no', ['no' => $order->order_no]) }} | {{ setting('site_name', 'Smart Vision Academy') }}</title>
    @if (icon_url())<link rel="icon" type="image/png" href="{{ icon_url() }}">@else<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">@endif
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/bornomala/Bornomala-Bold.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('assets/fonts/bornomala/bornomala.css') }}?v={{ filemtime(public_path('assets/fonts/bornomala/bornomala.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/site/site.css') }}?v={{ filemtime(public_path('assets/site/site.css')) }}">
</head>
<body style="background:var(--soft)">
<div class="page-body" style="padding:32px 16px">
    <div class="no-print" style="max-width:820px;margin:0 auto 1rem;display:flex;gap:.6rem;justify-content:flex-end">
        <button type="button" class="btn btn-dark" data-print>{!! icon('printer') !!} {{ __('Print or save PDF') }}</button>
    </div>
    <div class="invoice">
        <div class="invoice-head">
            <div>
                @if (logo_url())<img src="{{ logo_url() }}" alt="" style="height:52px;width:auto;margin-bottom:.5rem">@else<span class="brand-text"><strong>{{ setting('site_name', 'Smart Vision Academy') }}</strong><small>{{ __('Publications') }}</small></span>@endif
                <div class="small muted">{{ setting('address') }}<br>{{ setting('phone') }} · {{ setting('email_publications', setting('email')) }}</div>
            </div>
            <div style="text-align:right">
                <h1 style="font-size:1.6rem;margin:0">{{ __('INVOICE') }}</h1>
                <div><strong>{{ $order->order_no }}</strong></div>
                <div class="small muted">{{ dhaka_time($order->created_at) }}</div>
                <div class="small">{{ __('Status') }}: {{ __($order->statusLabel()) }} · {{ __($order->paymentLabel()) }}</div>
            </div>
        </div>
        <div class="form-row" style="margin-bottom:1.2rem">
            <div><div class="small muted">{{ __('Bill and ship to') }}</div><strong>{{ $order->name }}</strong><div>{{ $order->phone }}</div><div>{{ $order->email }}</div><div>{{ $order->address }}, {{ $order->district }}</div></div>
            <div style="text-align:right"><div class="small muted">{{ __('Payment') }}</div><div>{{ $order->paymentMethodName() }}</div>@if ($order->transaction_id)<div class="small">{{ __('Trx') }}: {{ $order->transaction_id }}</div>@endif @if ($order->tracking_no)<div class="small">{{ __('Courier') }}: {{ $order->courier }} {{ $order->tracking_no }}</div>@endif</div>
        </div>
        <table>
            <thead><tr><th>#</th><th>{{ __('Book') }}</th><th class="num">{{ __('Price') }}</th><th class="num">{{ __('Qty') }}</th><th class="num">{{ __('Total') }}</th></tr></thead>
            <tbody>
            @foreach ($order->items as $i => $it)
                <tr><td>{{ $i + 1 }}</td><td>{{ $it->title }}</td><td class="num">{{ money($it->price) }}</td><td class="num">{{ $it->quantity }}</td><td class="num">{{ money($it->total) }}</td></tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="4" class="num">{{ __('Subtotal') }}</td><td class="num">{{ money($order->subtotal) }}</td></tr>
                <tr><td colspan="4" class="num">{{ __('Delivery (:z)', ['z' => __(\App\Models\Order::ZONES[$order->delivery_zone] ?? '')]) }}</td><td class="num">{{ money($order->delivery_charge) }}</td></tr>
                @if ((float) $order->discount > 0)<tr><td colspan="4" class="num">{{ __('Discount') }}</td><td class="num">-{{ money($order->discount) }}</td></tr>@endif
                <tr><td colspan="4" class="num"><strong>{{ __('Grand total') }}</strong></td><td class="num"><strong>{{ money($order->total) }}</strong></td></tr>
                <tr><td colspan="5" class="small"><strong>{{ __('In words:') }}</strong> {{ \App\Support\TakaWords::convert($order->total) }}</td></tr>
            </tfoot>
        </table>
        <p class="small muted mt-3 mb-0">{{ __('Thank you for choosing :site. For help, call :phone.', ['site' => setting('site_name', 'Smart Vision Academy'), 'phone' => setting('phone')]) }}</p>
    </div>
</div>
<script src="{{ asset('assets/site/site.js') }}?v={{ filemtime(public_path('assets/site/site.js')) }}"></script>
</body>
</html>
