@php
    $soldOut = $book->stock <= 0;
    $off = $book->hasDiscount() ? (int) round((1 - $book->discount_price / max(1, $book->price)) * 100) : 0;
@endphp
<article class="book-card {{ $soldOut ? 'is-out' : '' }}">
    <a href="{{ $book->url() }}" class="bk-media" tabindex="-1" aria-hidden="true">
        @if ($off > 0 && ! $soldOut)<span class="bk-off"><b>{{ num($off) }}%</b>{{ __('OFF') }}</span>@endif
        @if ($soldOut)<span class="bk-out">{{ __('Out of stock') }}</span>@endif
        @include('site.partials.book-cover', ['book' => $book, 'flag' => false])
    </a>
    <div class="book-info">
        <h3><a href="{{ $book->url() }}">{{ $book->title }}</a></h3>
        <div class="by">{{ $book->author ?: __('Smart Vision Publications') }}</div>
        <div class="bk-price">
            <strong>{{ money($book->price()) }}</strong>
            @if ($book->hasDiscount())<del>{{ money($book->price) }}</del>@endif
        </div>
        @if (! $soldOut && $book->isLowStock())
            <div class="book-stock low">{{ __('Only :n left', ['n' => num($book->stock)]) }}</div>
        @endif
        <form method="POST" action="{{ route('cart.add') }}" class="bk-cart" data-add-to-cart>
            @csrf
            <input type="hidden" name="book_id" value="{{ $book->id }}">
            <button class="add-btn" @disabled($soldOut)>{!! icon('cart') !!}<span>{{ $soldOut ? __('Out of stock') : __('Add to cart') }}</span></button>
        </form>
    </div>
</article>
