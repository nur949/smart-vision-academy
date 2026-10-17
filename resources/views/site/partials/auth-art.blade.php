<div class="auth-art" aria-hidden="true">
    @if (! empty($heroMosaic))<div class="hero-mosaic">@foreach (array_merge($heroMosaic, $heroMosaic) as $m)<img src="{{ media($m) }}" alt="" loading="lazy" width="300" height="188">@endforeach</div>@endif
    <div class="auth-art-text"><span class="bar"></span><p>Start learning with <b>{{ setting('site_short_name', 'Smart Vision') }}</b></p></div>
</div>
