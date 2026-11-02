@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', __('Checkout'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Cart' => route('cart'), 'Checkout' => null], 'title' => 'Checkout', 'text' => 'Delivery to your door anywhere in Bangladesh.'])

<section class="page-body">
    <div class="container cart-layout">
        <form method="POST" action="{{ route('checkout.place') }}" enctype="multipart/form-data" class="form-card" id="checkout-form">
            @csrf
            <input type="hidden" name="checkout_token" value="{{ $checkoutToken }}">
            @include('site.partials.errors')
            @guest<div class="alert alert-info">{{ __('Have an account?') }} <a href="{{ route('login') }}">{{ __('Log in') }}</a> {{ __('to keep this order in your history. Or continue as a guest.') }}</div>@endguest

            <h2 style="font-size:1.25rem">{{ __('Delivery details') }}</h2>
            <div class="form-row">
                <div class="field"><label for="name">{{ __('Full name') }} <span class="req">*</span></label><input class="input" id="name" name="name" value="{{ old('name', $user?->name) }}" required autocomplete="name"></div>
                <div class="field"><label for="phone">{{ __('Mobile number') }} <span class="req">*</span></label><input class="input" id="phone" name="phone" value="{{ old('phone', $user?->phone) }}" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX"><div class="hint">{{ __('You will need this with your Order ID to track the order.') }}</div></div>
            </div>
            <div class="form-row">
                <div class="field"><label for="email">{{ __('Email (for the invoice)') }}</label><input type="email" class="input" id="email" name="email" value="{{ old('email', $user?->email) }}" autocomplete="email"></div>
                <div class="field">
                    <label for="district">{{ __('District') }} <span class="req">*</span></label>
                    <select class="select" id="district" name="district" required><option value="">{{ __('Choose district') }}</option>@foreach (\App\Models\Taxonomy::DISTRICTS as $d)<option value="{{ $d }}" @selected(old('district', $user?->district) === $d)>{{ __($d) }}</option>@endforeach</select>
                </div>
            </div>
            <div class="field"><label for="address">{{ __('Full address') }} <span class="req">*</span></label><textarea class="textarea" id="address" name="address" required rows="2" style="min-height:80px" placeholder="{{ __('House, road, area, thana') }}">{{ old('address', $user?->address) }}</textarea></div>

            <div class="field">
                <span class="label-text">{{ __('Delivery area') }}</span>
                <div class="zone-opts pay-options">
                    @foreach (\App\Models\Order::ZONES as $k => $l)
                        <div class="pay-opt">
                            <input type="radio" name="delivery_zone" id="zone_{{ $k }}" value="{{ $k }}" @checked(old('delivery_zone', $zone) === $k) data-zone-switch="{{ route('checkout', ['zone' => $k]) }}">
                            <label for="zone_{{ $k }}"><strong>{{ __($l) }}</strong><span>{{ money($k === 'outside' ? setting('delivery_outside', 130) : setting('delivery_inside', 70)) }}</span></label>
                        </div>
                    @endforeach
                </div>
            </div>

            <h2 style="font-size:1.25rem" class="mt-3">{{ __('Payment') }}</h2>
            @include('site.partials.payment-fields', ['methods' => $methods, 'amount' => $summary['total'], 'allowCod' => $codAllowed && ($zone === 'inside' || (string) setting('cod_outside_dhaka', '1') === '1')])
            @include('site.grow.partials.checkout-extras')

            <div class="field mt-2"><label for="note">{{ __('Order note') }}</label><textarea class="textarea" id="note" name="note" rows="2" style="min-height:70px" placeholder="{{ __('Delivery time, landmark') }}">{{ old('note') }}</textarea></div>
            @if (setting('checkout_note'))<div class="alert alert-info small">{{ setting('checkout_note') }}</div>@endif
            <button class="btn btn-accent btn-lg btn-block">{{ __('Place order: :t', ['t' => money($summary['total'])]) }} {!! icon('arrow-right') !!}</button>
        </form>

        <aside class="summary-card">
            <h3>{{ __('Your order') }}</h3>
            @foreach ($summary['lines'] as $l)
                <div class="sum-row"><span>{{ \Illuminate\Support\Str::limit($l['book']->title, 34) }}&nbsp;×&nbsp;{{ $l['qty'] }}</span><span>{{ money($l['total']) }}</span></div>
            @endforeach
            <div class="sum-row" style="border-top:1px solid var(--line);margin-top:.5rem;padding-top:.8rem"><span>{{ __('Subtotal') }}</span><span>{{ money($summary['subtotal']) }}</span></div>
            <div class="sum-row"><span>{{ __('Delivery (:z)', ['z' => __(\App\Models\Order::ZONES[$zone])]) }}</span><span>{{ $summary['delivery'] > 0 ? money($summary['delivery']) : __('Free') }}</span></div>
            @if ($summary['discount'] > 0)<div class="sum-row" style="color:var(--green)"><span>{{ __('Coupon :c', ['c' => $summary['coupon']->code]) }}</span><span>-{{ money($summary['discount']) }}</span></div>@endif
            <div class="sum-row total"><span>{{ __('Grand total') }}</span><span>{{ money($summary['total']) }}</span></div>
            @if (setting('free_delivery_over') && $summary['delivery'] > 0)<p class="small muted mt-1 mb-0">{{ __('Free delivery for orders over :m.', ['m' => money(setting('free_delivery_over'))]) }}</p>@endif
        </aside>
    </div>
</section>
@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
var districtSel = document.getElementById('district');
if (districtSel) districtSel.addEventListener('change', function () {
    var want = districtSel.value === 'Dhaka' ? 'inside' : 'outside';
    var radio = document.getElementById('zone_' + want);
    if (districtSel.value && radio && !radio.checked) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
});
document.querySelectorAll('[data-zone-switch]').forEach(function (r) {
    r.addEventListener('change', function () {
        var form = document.getElementById('checkout-form');
        var data = {};
        new FormData(form).forEach(function (v, k) { if (typeof v === 'string' && k !== '_token') data[k] = v; });
        try { sessionStorage.setItem('sva-checkout', JSON.stringify(data)); } catch (e) {}
        window.location = r.dataset.zoneSwitch;
    });
});
try {
    var saved = JSON.parse(sessionStorage.getItem('sva-checkout') || 'null');
    if (saved) {
        Object.keys(saved).forEach(function (k) {
            var el = document.querySelector('#checkout-form [name="' + k + '"]');
            if (el && el.type !== 'radio' && el.type !== 'file' && !el.value) el.value = saved[k];
        });
        sessionStorage.removeItem('sva-checkout');
    }
} catch (e) {}
</script>
@endpush
@endsection
