<article class="book-card">
    <a href="{{ $book->url() }}">@include('site.partials.book-cover', ['book' => $book])</a>
    <div class="book-info">
        <h3><a href="{{ $book->url() }}">{{ $book->title }}</a></h3>
        <div class="by">{{ $book->author ?: ($book->typeLabel() ?? 'Smart Vision Publications') }}</div>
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
    </div>
</article>
