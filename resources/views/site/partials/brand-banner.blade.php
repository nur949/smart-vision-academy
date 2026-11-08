{{-- A wide banner the office uploads in Site settings; nothing renders until one is set. --}}
@if ($bannerPath = setting($key))
    <section class="brand-banner">
        <div class="container">
            <img src="{{ media($bannerPath) }}" alt="{{ $alt }}" width="1600" height="{{ $height ?? 900 }}" @if (! empty($lazy)) loading="lazy" @else fetchpriority="high" @endif>
        </div>
    </section>
@endif
