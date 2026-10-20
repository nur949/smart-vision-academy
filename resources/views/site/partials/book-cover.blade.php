@php $hue = (crc32((string) $book->title) % 360); @endphp
<div class="book-cover">
    @if ($book->cover)
        <img src="{{ media($book->cover) }}" alt="{{ __(':title cover', ['title' => $book->title]) }}" loading="lazy">
    @else
        <div class="cover-art" style="--h: {{ $hue }}" role="img" aria-label="{{ __(':title cover', ['title' => $book->title]) }}">
            <span class="ca-top">{{ setting('site_short_name', 'Smart Vision') }} Publications</span>
            <span class="ca-bar"></span>
            <span class="ca-title">{{ \Illuminate\Support\Str::limit($book->title, 70) }}</span>
            @if ($book->edition || $book->author)<span class="ca-sub">{{ $book->edition ?: $book->author }}</span>@endif
        </div>
    @endif
    @if ($flag ?? true)
        @if ($book->stock <= 0)
            <span class="book-flag tag tag-red">{{ __('Out of stock') }}</span>
        @elseif ($book->hasDiscount())
            <span class="book-flag tag tag-orange">{{ num(round((1 - $book->discount_price / max(1, $book->price)) * 100)) }}% {{ __('OFF') }}</span>
        @endif
    @endif
</div>
