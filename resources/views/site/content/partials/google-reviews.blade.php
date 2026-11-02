@php $gReviews = \App\Services\GoogleReviews::get(); @endphp
@if ($gReviews)
@include('site.content.partials.assets')
<section class="ct-greviews" aria-labelledby="ct-gr-h">
    <div class="container">
        <div class="ct-gr-head">
            <div>
                <h2 id="ct-gr-h">{{ __('What students say on Google') }}</h2>
                <p class="ct-gr-score">
                    <b>{{ num(number_format($gReviews['rating'], 1)) }}</b>
                    <span class="ct-stars" aria-label="{{ __(':r out of 5', ['r' => num(number_format($gReviews['rating'], 1))]) }}">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= round($gReviews['rating']) ? 'on' : '' }}">{!! icon('star') !!}</span>@endfor</span>
                    <span class="muted">{{ __(':n Google reviews', ['n' => num(number_format($gReviews['total']))]) }}</span>
                </p>
            </div>
            @if ($gReviews['url'])<a href="{{ $gReviews['url'] }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm">{{ __('Read all on Google') }} {!! icon('external') !!}</a>@endif
        </div>
        @if ($gReviews['reviews'])
            <div class="ct-gr-grid">
                @foreach ($gReviews['reviews'] as $r)
                    <blockquote class="ct-gr-item">
                        <span class="ct-stars" aria-label="{{ __(':r out of 5', ['r' => num($r['rating'])]) }}">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $r['rating'] ? 'on' : '' }}">{!! icon('star') !!}</span>@endfor</span>
                        <p>{{ \Illuminate\Support\Str::limit($r['text'], 280) }}</p>
                        <footer>
                            @if ($r['photo'])<img src="{{ $r['photo'] }}" alt="" width="36" height="36" loading="lazy" referrerpolicy="no-referrer">@else<span class="ct-author-init" aria-hidden="true">{{ initials($r['author']) }}</span>@endif
                            <span><strong>{{ $r['author'] }}</strong>@if ($r['when'])<small class="muted">{{ $r['when'] }}</small>@endif</span>
                        </footer>
                    </blockquote>
                @endforeach
            </div>
            <p class="muted small ct-gr-note">{{ __('Reviews from Google. We do not edit or pick them.') }}</p>
        @endif
    </div>
</section>
@endif
