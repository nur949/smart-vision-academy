@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', __('Your cart'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Shop' => route('books.index'), 'Cart' => null], 'title' => 'Your cart', 'text' => $summary['count'] ? __(':n items ready for checkout', ['n' => num($summary['count'])]) : __('Your cart is empty')])

<section class="page-body">
    <div class="container">
        {{-- Quantity, remove and coupon changes save through AJAX (cartPage); without JS the forms post normally. --}}
        <div class="cart-ajax" x-data="cartPage" :class="busyClass" @click="onClick" @change="onChange" @submit="onSubmit" data-cart-body>
            @include('site.shop.partials.cart-body')
        </div>
    </div>
</section>
@endsection
