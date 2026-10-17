@extends('layouts.site')
@section('title', $book->meta_title ?: $book->title)
@section('description', $book->meta_description ?: ($book->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($book->description), 160)))
@section('og_image', media($book->cover) ?? '')
@section('og_type', 'product')

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode(array_filter(['@context' => 'https://schema.org', '@type' => in_array($book->book_type, ['omr'], true) ? 'Product' : 'Book', 'name' => $book->title, 'author' => $book->author ? ['@type' => 'Person', 'name' => $book->author] : null, 'isbn' => $book->isbn, 'image' => media($book->cover), 'description' => $book->excerpt, 'offers' => ['@type' => 'Offer', 'price' => $book->price(), 'priceCurrency' => 'BDT', 'availability' => $book->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => url()->current()]]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php
    // Preview: the uploaded sample pages, or the book's public sample chapter.
    $chapter = $book->sample_file ? null : $book->resources->first(fn ($r) => $r->type === 'sample_chapter' && $r->access === 'public' && $r->file);
    $sample = $book->sample_file ? media($book->sample_file) : ($chapter ? route('resources.file', $chapter->slug) : null);
    $isPdf = $sample && str_ends_with(strtolower($book->sample_file ?: (string) $chapter?->file), '.pdf');
    $specs = [__('Author') => $book->author, __('Editor') => $book->editor, __('Edition') => $book->edition, __('Year') => $book->publish_year ? num($book->publish_year) : null, __('Pages') => $book->pages ? num($book->pages) : null, __('Language') => $book->language ? __($book->language) : null, 'ISBN' => $book->isbn, __('Specialty') => $book->specialty, __('Subject') => $book->subject?->label()];
@endphp

@section('content')
<section class="tb-wrap">
    <div class="container">
        <nav class="tl-crumbs"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('books.index') }}">{{ __('Shop') }}</a>@if ($book->category){!! icon('chevron-right') !!}<a href="{{ route('books.index', ['category' => $book->category->slug]) }}">{{ $book->category->label() }}</a>@endif</nav>
        <div class="tb-grid">
            <div class="tb-media">
                <div class="tb-cover">@include('site.partials.book-cover', ['book' => $book])</div>
                @if ($sample)
                    <button type="button" class="tbtn tbtn-ghostdark tb-peek" data-peek>{!! icon('book-open') !!} {{ __('Read a few pages') }}</button>
                @endif
            </div>

            <div class="tb-info">
                <div class="tb-tags">
                    @if ($book->category)<span>{{ $book->category->label() }}</span>@endif
                    @if ($book->typeLabel())<span>{{ $book->typeLabel() }}</span>@endif
                    @if ($book->edition)<span>{{ $book->edition }}</span>@endif
                </div>
                <h1>{{ $book->title }}</h1>
                @if ($book->subtitle)<p class="tb-sub">{{ $book->subtitle }}</p>@endif
                @if ($book->author || $book->editor)<p class="tb-by">{{ $book->author ? __('By :a', ['a' => $book->author]) : '' }}{{ $book->editor ? ($book->author ? ' · ' : '').__('Edited by :e', ['e' => $book->editor]) : '' }}</p>@endif

                <div class="tb-buy">
                    <div class="tc-price">
                        <strong>{{ money($book->price()) }}</strong>
                        @if ($book->hasDiscount())<del>{{ money($book->price) }}</del><span class="off">{{ __(':p% off', ['p' => num(round(($book->price - $book->price()) / max(1, $book->price) * 100))]) }}</span>@endif
                    </div>
                    <p class="tb-stock">
                        @if ($book->stock <= 0)<span class="out">{{ __('Out of stock') }}</span>
                        @elseif ($book->isLowStock())<span class="low">{{ __('Only :n left', ['n' => num($book->stock)]) }}</span>
                        @else<span class="ok">{!! icon('check-circle') !!} {{ __('In stock') }}</span>@endif
                    </p>
                    @if ($book->inStock())
                        <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart class="tb-actions">
                            @csrf
                            <input type="hidden" name="book_id" value="{{ $book->id }}">
                            <div class="qty" data-qty>
                                <button type="button" data-step="-1" aria-label="{{ __('Less') }}">{!! icon('minus') !!}</button>
                                <input type="number" name="qty" value="1" min="1" max="{{ min(20, $book->stock) }}" aria-label="{{ __('Quantity') }}">
                                <button type="button" data-step="1" aria-label="{{ __('More') }}">{!! icon('plus') !!}</button>
                            </div>
                            <button class="tbtn tbtn-ghostdark">{!! icon('cart') !!} {{ __('Add to cart') }}</button>
                        </form>
                        <form method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="book_id" value="{{ $book->id }}"><input type="hidden" name="goto" value="checkout">
                            <button class="tbtn tbtn-green tb-now">{{ __('Buy now') }} {!! icon('arrow-right') !!}</button>
                        </form>
                    @endif
                    <ul class="tb-perks">
                        <li>{!! icon('truck') !!} <span><b>{{ __('Delivery charge') }}</b> {{ __('Inside Dhaka :in, outside Dhaka :out', ['in' => money(setting('delivery_inside', 70)), 'out' => money(setting('delivery_outside', 130))]) }}</span></li>
                        <li>{!! icon('clock') !!} <span>{{ __(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days')) }}</span></li>
                        <li>{!! icon('cash') !!} <span>{{ __('Cash on delivery, bKash, Nagad and Rocket') }}</span></li>
                        @if ($book->resources->isNotEmpty())<li>{!! icon('qr') !!} <span>{{ __('Includes QR-linked videos and supplements') }}</span></li>@endif
                    </ul>
                </div>

                @if ($courses->isNotEmpty())
                    <div class="tb-bundle">
                        {!! icon('gift') !!}
                        <div><strong>{{ __('Free with these courses') }}</strong>@foreach ($courses as $c)<a href="{{ $c->url() }}">{{ $c->title }}</a>@endforeach</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="tb-body">
            <div class="tb-main">
                @if ($book->highlights)
                    <div class="tc-block"><h2>{{ __('Inside this book') }}</h2><ul class="tc-learn">@foreach ($book->highlights as $h)<li>{!! icon('check') !!} {{ $h }}</li>@endforeach</ul></div>
                @endif
                @if ($book->description)
                    <div class="tc-block"><h2>{{ __('About the book') }}</h2><div class="prose">{!! $book->description !!}</div></div>
                @endif
                @if ($book->resources->isNotEmpty())
                    <div class="tc-block"><h2>{{ __('Book resources') }}</h2><div class="grid" style="gap:12px">@foreach ($book->resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div></div>
                @endif
            </div>
            <aside class="tb-specs">
                <div class="tc-block">
                    <h2>{{ __('Details') }}</h2>
                    <dl>
                        @foreach ($specs as $k => $v)@if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif @endforeach
                        @if ($book->course)<div><dt>{{ __('Related course') }}</dt><dd><a href="{{ $book->course->url() }}">{{ $book->course->title }}</a></dd></div>@endif
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</section>

@if ($related->isNotEmpty())
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><h2>{{ __('You may also need') }}</h2><a href="{{ route('books.index') }}" class="ld-link">{{ __('All books') }} {!! icon('arrow-right') !!}</a></div>
            <div class="ts-grid">@foreach ($related as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>
        </div>
    </section>
@endif

@if ($sample)
    <div class="tb-modal" data-peek-modal hidden role="dialog" aria-modal="true" aria-label="{{ __('Read a few pages') }}">
        <div class="tb-modal-box">
            <div class="tb-modal-head"><strong>{{ $book->title }}</strong><button type="button" data-peek-close aria-label="{{ __('Close') }}">{!! icon('x') !!}</button></div>
            @if ($isPdf)
                <iframe data-src="{{ $sample }}#toolbar=0&navpanes=0" title="{{ __('Sample pages') }}"></iframe>
            @else
                <div class="tb-modal-img"><img data-src="{{ $sample }}" alt="{{ __('Sample pages') }}"></div>
            @endif
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var m = document.querySelector('[data-peek-modal]');
    if (!m) return;
    var open = function () {
        var f = m.querySelector('[data-src]');
        if (f && !f.src) f.src = f.dataset.src;
        m.hidden = false; document.body.style.overflow = 'hidden';
    };
    var close = function () { m.hidden = true; document.body.style.overflow = ''; };
    document.querySelectorAll('[data-peek]').forEach(function (b) { b.addEventListener('click', open); });
    m.querySelectorAll('[data-peek-close]').forEach(function (b) { b.addEventListener('click', close); });
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !m.hidden) close(); });
})();
</script>
@endpush
