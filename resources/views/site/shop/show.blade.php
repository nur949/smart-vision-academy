@extends('layouts.site')
@section('body_class', 'pg-shop')
@section('title', $book->meta_title ?: $book->title)
@section('description', $book->meta_description ?: ($book->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($book->description), 160)))
@section('og_image', media($book->cover) ?? '')
@section('og_type', 'product')

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode(array_filter(['@'.'context' => 'https://schema.org', '@type' => in_array($book->book_type, ['omr'], true) ? 'Product' : 'Book', 'name' => $book->title, 'author' => $book->author ? ['@type' => 'Person', 'name' => $book->author] : null, 'isbn' => $book->isbn, 'image' => media($book->cover), 'description' => $book->excerpt, 'offers' => ['@type' => 'Offer', 'price' => $book->price(), 'priceCurrency' => 'BDT', 'availability' => $book->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock', 'url' => url()->current()]]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@php
    // Preview: the uploaded sample pages, or the book's public sample chapter.
    $chapter = $book->sample_file ? null : $book->resources->first(fn ($r) => $r->type === 'sample_chapter' && $r->access === 'public' && $r->file);
    $sample = $book->sample_file ? media($book->sample_file) : ($chapter ? route('resources.file', $chapter->slug) : null);
    $isPdf = $sample && str_ends_with(strtolower($book->sample_file ?: (string) $chapter?->file), '.pdf');
    $specs = [__('Edition') => $book->edition, __('Year') => $book->publish_year ? num($book->publish_year) : null, __('Pages') => $book->pages ? num($book->pages) : null, __('Language') => $book->language ? __($book->language) : null, __('Binding') => $book->binding, __('Audience') => $book->audience, 'SKU' => $book->sku, 'ISBN' => $book->isbn, __('Specialty') => $book->specialty, __('Subject') => $book->subject?->label()];
    $tocItems = $book->toc ? preg_split('/\r\n|\r|\n/', trim($book->toc)) : [];
    $tabs = array_filter([
        'about' => __('About this book'),
        'contents' => ($tocItems || $book->highlights) ? __('Contents') : null,
        'sample' => $sample ? __('Sample') : null,
        'authors' => ($book->author || $book->editor) ? __('Authors') : null,
        'info' => __('Book information'),
        'resources' => ($book->resources->isNotEmpty() || $book->corrections->isNotEmpty()) ? __('Resources') : null,
    ]);
@endphp

@section('content')
<section class="tb-wrap">
    <div class="container">
        <nav class="tl-crumbs"><a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('books.index') }}">{{ __('Publications') }}</a>@if ($book->category){!! icon('chevron-right') !!}<a href="{{ route('books.index', ['category' => $book->category->slug]) }}">{{ $book->category->label() }}</a>@endif</nav>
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
                    @if ($book->hasDiscount())<p class="tb-save">{{ __('You save :amt', ['amt' => money($book->savings())]) }}</p>@endif
                    <p class="tb-stock">
                        @if ($book->isPreorder())<span class="pre">{!! icon('clock') !!} {{ __('Pre-order') }}</span>
                        @elseif ($book->stock <= 0)<span class="out">{{ __('Out of stock') }}</span>
                        @elseif ($book->isLowStock())<span class="low">{{ __('Only :n left', ['n' => num($book->stock)]) }}</span>
                        @else<span class="ok">{!! icon('check-circle') !!} {{ __('In stock') }}</span>@endif
                    </p>
                    @if ($book->isPreorder() && $book->preorder_note)<p class="tb-prenote">{{ $book->preorder_note }}</p>@endif
                    @if ($book->orderable())
                        <form method="POST" action="{{ route('cart.add') }}" data-add-to-cart class="tb-actions">
                            @csrf
                            <input type="hidden" name="book_id" value="{{ $book->id }}">
                            <div class="qty" data-qty>
                                <button type="button" data-step="-1" aria-label="{{ __('Less') }}">{!! icon('minus') !!}</button>
                                <input type="number" name="qty" value="1" min="1" max="{{ $book->isPreorder() ? 20 : min(20, $book->stock) }}" aria-label="{{ __('Quantity') }}">
                                <button type="button" data-step="1" aria-label="{{ __('More') }}">{!! icon('plus') !!}</button>
                            </div>
                            <button class="tbtn tbtn-ghostdark">{!! icon('cart') !!} {{ $book->isPreorder() ? __('Pre-order') : __('Add to cart') }}</button>
                        </form>
                        <form method="POST" action="{{ route('cart.add') }}">
                            @csrf
                            <input type="hidden" name="book_id" value="{{ $book->id }}"><input type="hidden" name="goto" value="checkout">
                            <button class="tbtn tbtn-green tb-now">{{ $book->isPreorder() ? __('Pre-order now') : __('Buy now') }} {!! icon('arrow-right') !!}</button>
                        </form>
                    @endif
                    <div class="fav-slot">@include('site.partials.fav-button', ['item' => $book])</div>
                    <ul class="tb-perks">
                        <li>{!! icon('truck') !!} <span><b>{{ __('Delivery charge') }}</b> {{ __('Inside Dhaka :in, outside Dhaka :out', ['in' => money(setting('delivery_inside', 70)), 'out' => money(setting('delivery_outside', 130))]) }}</span></li>
                        <li>{!! icon('clock') !!} <span>{{ __(setting('delivery_time_text', 'Inside Dhaka 1 to 2 days, outside Dhaka 2 to 4 days')) }}</span></li>
                        <li>{!! icon('cash') !!} <span>{{ __('Cash on delivery, bKash, Nagad and Rocket') }}</span></li>
                        <li>{!! icon('refresh') !!} <span><a href="{{ route('page', 'refund-policy') }}">{{ __('Return and replacement policy') }}</a></span></li>
                        @if ($book->resources->isNotEmpty())<li>{!! icon('qr') !!} <span>{{ __('Includes QR-linked videos and supplements') }}</span></li>@endif
                    </ul>
                </div>

                @if ($courses->isNotEmpty())
                    <div class="tb-bundle">
                        {!! icon('gift') !!}
                        <div><strong>{{ __('Free with these courses') }}</strong>@foreach ($courses as $c)<a href="{{ $c->url() }}">{{ $c->label() }}</a>@endforeach</div>
                    </div>
                @endif
            </div>
        </div>

        <div class="tb-tabs" data-tabs>
            <div class="tb-tabnav" role="tablist">
                @foreach ($tabs as $id => $label)
                    <button type="button" role="tab" data-tab="{{ $id }}" class="{{ $loop->first ? 'active' : '' }}">{{ $label }}</button>
                @endforeach
            </div>

            <section data-panel="about" class="tb-panel active">
                @if ($book->description)<div class="prose">{!! $book->description !!}</div>@else<p class="lc-empty">{{ __('Description coming soon.') }}</p>@endif
                @if ($book->highlights)<ul class="tc-learn mt-2">@foreach ($book->highlights as $h)<li>{!! icon('check') !!} {{ $h }}</li>@endforeach</ul>@endif
            </section>

            @if (isset($tabs['contents']))
                <section data-panel="contents" class="tb-panel">
                    @if ($tocItems)
                        <ol class="tb-toc">@foreach ($tocItems as $line)@if (trim($line) !== '')<li>{{ $line }}</li>@endif @endforeach</ol>
                    @else
                        <ul class="tc-learn">@foreach ($book->highlights ?? [] as $h)<li>{!! icon('check') !!} {{ $h }}</li>@endforeach</ul>
                    @endif
                </section>
            @endif

            @if (isset($tabs['sample']))
                <section data-panel="sample" class="tb-panel">
                    <p>{{ __('Read approved contents and selected sample pages. The sample matches this edition.') }}</p>
                    <button type="button" class="tbtn tbtn-ghostdark tb-peek" data-peek>{!! icon('book-open') !!} {{ __('Read a sample') }}</button>
                </section>
            @endif

            @if (isset($tabs['authors']))
                <section data-panel="authors" class="tb-panel">
                    <dl class="tb-dl">
                        @if ($book->author)<div><dt>{{ __('Author') }}</dt><dd>{{ $book->author }}</dd></div>@endif
                        @if ($book->editor)<div><dt>{{ __('Editor') }}</dt><dd>{{ $book->editor }}</dd></div>@endif
                        <div><dt>{{ __('Publisher') }}</dt><dd>{{ __('Smart Vision Publications') }}</dd></div>
                    </dl>
                </section>
            @endif

            <section data-panel="info" class="tb-panel">
                <dl class="tb-dl">
                    @foreach ($specs as $k => $v)@if ($v)<div><dt>{{ $k }}</dt><dd>{{ $v }}</dd></div>@endif @endforeach
                    @if ($book->course)<div><dt>{{ __('Related course') }}</dt><dd><a href="{{ $book->course->url() }}">{{ $book->course->label() }}</a></dd></div>@endif
                </dl>
            </section>

            @if (isset($tabs['resources']))
                <section data-panel="resources" class="tb-panel">
                    @if ($book->resources->isNotEmpty())
                        <div class="grid" style="gap:12px">@foreach ($book->resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
                    @endif
                    @if ($book->corrections->isNotEmpty())
                        <h3 class="ld-h3 mt-2">{{ __('Corrections and updates') }}</h3>
                        <ul class="tb-corrections">
                            @foreach ($book->corrections as $c)
                                <li><strong>{{ $c->title }}</strong>@if ($c->edition) · {{ $c->edition }}@endif @if ($c->published_at)<small>{{ local_date($c->published_at, 'd M Y') }}</small>@endif @if ($c->note)<p>{{ $c->note }}</p>@endif</li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif
        </div>
    </div>
</section>

@if ($related->isNotEmpty())
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="bk-panel">
                <div class="thead"><h2>{{ __('You may also need') }}</h2><a href="{{ route('books.index') }}" class="bk-all">{{ __('See all') }}</a></div>
                <div class="ts-grid">@foreach ($related as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>
            </div>
        </div>
    </section>
@endif

@if ($sample)
    <div class="tb-modal" data-peek-modal hidden role="dialog" aria-modal="true" aria-label="{{ __('Read a few pages') }}">
        <div class="tb-modal-box">
            <div class="tb-modal-head">
                <strong>{{ $book->title }}</strong>
                <div class="tb-modal-tools">
                    <button type="button" data-zoom="-1" aria-label="{{ __('Zoom out') }}">{!! icon('minus') !!}</button>
                    <button type="button" data-zoom="1" aria-label="{{ __('Zoom in') }}">{!! icon('plus') !!}</button>
                    <button type="button" data-peek-close aria-label="{{ __('Close') }}">{!! icon('x') !!}</button>
                </div>
            </div>
            @if ($isPdf)
                <div class="tb-modal-pdf">@include('site.partials.pdf-viewer', ['src' => $sample, 'title' => __('Sample pages')])</div>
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
    var tabs = document.querySelector('[data-tabs]');
    if (tabs) {
        tabs.querySelectorAll('[data-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.dataset.tab;
                tabs.querySelectorAll('[data-tab]').forEach(function (b) { b.classList.toggle('active', b === btn); });
                tabs.querySelectorAll('[data-panel]').forEach(function (p) { p.classList.toggle('active', p.dataset.panel === id); });
                if (id === 'sample') { var pk = tabs.querySelector('[data-peek]'); }
            });
        });
    }
    var m = document.querySelector('[data-peek-modal]');
    if (!m) return;
    var scale = 1;
    var content = m.querySelector('[data-src]');
    var applyZoom = function () { if (content) content.style.transform = 'scale(' + scale + ')'; };
    var open = function () {
        if (content && !content.src) content.src = content.dataset.src;
        m.hidden = false; document.body.style.overflow = 'hidden';
    };
    var close = function () { m.hidden = true; document.body.style.overflow = ''; };
    document.querySelectorAll('[data-peek]').forEach(function (b) { b.addEventListener('click', open); });
    m.querySelectorAll('[data-peek-close]').forEach(function (b) { b.addEventListener('click', close); });
    m.querySelectorAll('[data-zoom]').forEach(function (b) {
        b.addEventListener('click', function () { scale = Math.min(2.5, Math.max(0.6, scale + 0.2 * parseInt(b.dataset.zoom, 10))); applyZoom(); });
    });
    m.addEventListener('click', function (e) { if (e.target === m) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !m.hidden) close(); });
})();
</script>
@endpush
