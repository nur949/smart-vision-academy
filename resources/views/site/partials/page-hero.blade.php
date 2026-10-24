<section class="page-hero">
    @if (! empty($heroMosaic) && count($heroMosaic))
        <div class="hero-mosaic" aria-hidden="true">
            @foreach ($heroMosaic as $m)<img src="{{ media($m) }}" alt="" loading="lazy" width="300" height="188">@endforeach
        </div>
    @endif
    <div class="container">
        <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            @foreach ($crumbs ?? [] as $label => $url)
                {!! icon('chevron-right') !!}
                @if ($url)<a href="{{ $url }}">{{ __($label) }}</a>@else<span>{{ __($label) }}</span>@endif
            @endforeach
        </nav>
        <h1>{!! accent(__($title)) !!}<span class="hd-cur" aria-hidden="true">_</span></h1>
        @if (! empty($text))<p>{{ __($text) }}</p>@endif
        {{ $slot ?? '' }}
    </div>
</section>
