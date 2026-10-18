<article class="book-card">
    <a href="{{ $book->url() }}">@include('site.partials.book-cover', ['book' => $book])</a>
    <div class="book-info">
        <h3><a href="{{ $book->url() }}">{{ $book->title }}</a></h3>
        <div class="by">{{ $book->author ?: 'Smart Vision Publications' }}@if ($book->editor) · {{ $book->editor }}@endif</div>
        <div class="book-meta">
            @if ($book->edition)<span>{{ $book->edition }}</span>@endif
            <span class="book-type">{{ $book->typeLabel() }}</span>
        </div>
        @if ($book->stock <= 0)
            <div class="book-stock out">{!! icon('x') !!} {{ __('Out of stock') }}</div>
        @elseif ($book->isLowStock())
            <div class="book-stock low">{!! icon('alert') !!} {{ __('Only :n left', ['n' => num($book->stock)]) }}</div>
        @else
            <div class="book-stock in">{!! icon('check-circle') !!} {{ __('In stock') }}</div>
        @endif
        <div class="book-buy">
            <div class="price">
                <strong>{{ money($book->price()) }}</strong>
                @if ($book->hasDiscount())<del>{{ money($book->price) }}</del>@endif
            </div>
            <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart>
                @csrf
                <input type="hidden" name="book_id" value="{{ $book->id }}">
                <button class="add-btn" @disabled($book->stock <= 0) aria-label="{{ __('Add to cart') }}" title="{{ $book->stock <= 0 ? __('Out of stock') : __('Add to cart') }}">{!! icon('cart') !!}</button>
            </form>
        </div>
        <a href="{{ $book->url() }}" class="book-details-link">{{ __('View details') }} {!! icon('arrow-right') !!}</a>
    </div>
</article>
