{{-- The active popups for this page; the browser opens one per page view, the first this visitor has not seen. Included once from the site layout. Never on admission, checkout or payment pages. --}}
@php
    $growPage = match (true) {
        request()->routeIs('home') => 'home',
        request()->routeIs('courses.index') => 'courses',
        request()->routeIs('courses.show') => 'course',
        request()->routeIs('books.*', 'cart') => 'shop',
        default => 'other',
    };
    $growBlocked = request()->routeIs('courses.enroll', 'checkout', 'payment.*', 'orders.*', 'login', 'register', 'password.*');
    $popups = $growBlocked ? collect() : \App\Models\Popup::forPage($growPage, ! auth()->check());
@endphp
@if ($popups->isNotEmpty())
@include('site.grow.partials.assets', ['late' => true])
@foreach ($popups as $popup)
<div x-data="growPopup" data-id="{{ $popup->id }}" data-trigger="{{ $popup->trigger }}" data-delay="{{ (int) $popup->delay_seconds }}" data-scroll="{{ (int) $popup->scroll_percent }}" data-frequency="{{ $popup->frequency }}" @keydown="keydown">
    <div class="grow-pop" x-show="open" style="display:none" @click.self="close">
        <div class="grow-pop-box" role="dialog" aria-modal="true" aria-labelledby="grow-pop-title-{{ $popup->id }}">
            <button type="button" class="grow-pop-x" data-grow-close @click="close" aria-label="{{ __('Close') }}">{!! icon('x') !!}</button>
            @if ($popup->image)<img src="{{ media($popup->image) }}" alt="" width="460" height="259" loading="lazy">@endif
            <h2 id="grow-pop-title-{{ $popup->id }}">{{ __($popup->title) }}</h2>
            @if ($popup->body)<p>{{ __($popup->body) }}</p>@endif
            @if ($popup->coupon_code)
                <div class="grow-coupon">
                    <code>{{ $popup->coupon_code }}</code>
                    <button type="button" class="btn btn-sm btn-outline" data-copy="{{ $popup->coupon_code }}">{{ __('Copy code') }}</button>
                    <span class="small muted">{{ __('Coupon for printed books at checkout') }}</span>
                </div>
            @endif
            <div class="grow-pop-actions">
                @if ($popup->button_url)<a href="{{ $popup->button_url }}" class="btn btn-primary">{{ __($popup->button_text ?: 'See details') }}</a>@endif
                <button type="button" class="btn btn-outline" @click="close">{{ __('Not now') }}</button>
            </div>
        </div>
    </div>
</div>
@endforeach
@endif
