@extends('layouts.site')
@section('title', __('Your cart'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Shop' => route('books.index'), 'Cart' => null], 'title' => 'Your cart', 'text' => $summary['count'] ? __(':n items ready for checkout', ['n' => num($summary['count'])]) : __('Your cart is empty')])

<section class="page-body">
    <div class="container">
        @if (! $summary['lines'])
            <div class="empty">{!! icon('cart') !!}<h3>{{ __('No books in your cart') }}</h3><p>{{ __('Find guides, question banks and model tests for your exam.') }}</p><a href="{{ route('books.index') }}" class="btn btn-primary">{{ __('Browse books') }}</a></div>
        @else
            @if ($summary['problems'])
                <div class="alert alert-warn">@foreach ($summary['problems'] as $p)<div>{{ $p }}</div>@endforeach {{ __('Please change the quantity.') }}</div>
            @endif
            <div class="cart-layout">
                <form method="POST" action="{{ route('cart.update') }}" class="form-card" style="padding:1rem 1.4rem">
                    @csrf
                    @foreach ($summary['lines'] as $l)
                        <div class="cart-item">
                            <a href="{{ $l['book']->url() }}" class="thumb">@include('site.partials.book-cover', ['book' => $l['book'], 'flag' => false])</a>
                            <div>
                                <h3><a href="{{ $l['book']->url() }}">{{ $l['book']->title }}</a></h3>
                                <div class="small muted">{{ __(':p each', ['p' => money($l['price'])]) }}</div>
                                @if (isset($summary['problems'][$l['book']->id]))<div class="error-text">{{ $summary['problems'][$l['book']->id] }}</div>@endif
                            </div>
                            <div class="item-actions" style="text-align:right">
                                <div class="qty" data-qty>
                                    <button type="button" data-step="-1" aria-label="{{ __('Less') }}">{!! icon('minus') !!}</button>
                                    <input type="number" name="qty[{{ $l['book']->id }}]" value="{{ $l['qty'] }}" min="0" max="20" aria-label="{{ __('Quantity') }}">
                                    <button type="button" data-step="1" aria-label="{{ __('More') }}">{!! icon('plus') !!}</button>
                                </div>
                                <div class="mt-1"><strong style="color:var(--ink)">{{ money($l['total']) }}</strong></div>
                                <button name="remove" value="{{ $l['book']->id }}" class="btn btn-sm" style="color:var(--red);padding:.3rem 0">{!! icon('trash') !!} {{ __('Remove') }}</button>
                            </div>
                        </div>
                    @endforeach
                    <div style="display:flex;justify-content:space-between;gap:1rem;padding-top:1rem;flex-wrap:wrap">
                        <a href="{{ route('books.index') }}" class="btn btn-outline">{!! icon('arrow-left') !!} {{ __('Continue shopping') }}</a>
                        <button class="btn btn-outline">{!! icon('refresh') !!} {{ __('Update cart') }}</button>
                    </div>
                </form>
                <aside class="summary-card">
                    <h3>{{ __('Order summary') }}</h3>
                    <div class="sum-row"><span>{{ __('Subtotal') }}</span><span>{{ money($summary['subtotal']) }}</span></div>
                    <div class="sum-row"><span>{{ __('Delivery') }}</span><span class="muted small">{{ __('Calculated at checkout') }}</span></div>
                    @if ($summary['discount'] > 0)<div class="sum-row" style="color:var(--green)"><span>{{ __('Coupon :c', ['c' => $summary['coupon']->code]) }}</span><span>-{{ money($summary['discount']) }}</span></div>@endif
                    <div class="sum-row total"><span>{{ __('Total (before delivery)') }}</span><span>{{ money($summary['subtotal'] - $summary['discount']) }}</span></div>
                    <form method="POST" action="{{ route('checkout.coupon') }}" class="coupon-form">
                        @csrf
                        <input name="code" class="input" placeholder="{{ __('Coupon code') }}" value="{{ session('coupon') }}" style="text-transform:uppercase">
                        <button class="btn btn-outline">{{ __('Apply') }}</button>
                    </form>
                    @if ($summary['coupon_error'])<div class="error-text">{{ $summary['coupon_error'] }}</div>@endif
                    <a href="{{ route('checkout') }}" class="btn btn-accent btn-block btn-lg mt-2 {{ $summary['problems'] ? 'disabled' : '' }}">{{ __('Checkout') }} {!! icon('arrow-right') !!}</a>
                    <p class="small muted center mt-1 mb-0">{{ __('No account needed. Guest checkout is fine.') }}</p>
                </aside>
            </div>
        @endif
    </div>
</section>
@endsection
