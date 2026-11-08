<section class="qx-books" aria-labelledby="qx-books-h">
    <div class="qx-books-head">
        <h2 id="qx-books-h">{{ __('Books for this exam') }}</h2>
        <a href="{{ route('books.index') }}">{{ __('All books') }} {!! icon('chevron-right') !!}</a>
    </div>
    <ul class="qx-books-list">
        @foreach ($books as $book)
            <li>
                <a href="{{ $book->url() }}" class="qx-book">
                    @include('site.partials.book-cover', ['book' => $book, 'flag' => false])
                    <span class="qx-book-t">{{ $book->title }}</span>
                    @if ($book->price() > 0)<span class="qx-book-p">{{ money($book->price()) }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
</section>
