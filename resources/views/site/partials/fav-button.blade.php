{{-- Heart toggle for favourites. Pass $item (course, book, paper, free resource, career or blog post). --}}
@php
    $favType = \App\Models\Favourite::typeOf($item);
    $favOn = $favType && \App\Models\Favourite::has(auth()->user(), $item);
@endphp
@once
    @push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-account.css') }}?v={{ filemtime(public_path('assets/site/mod-account.css')) }}">@endpush
    @push('scripts')<script src="{{ asset('assets/site/mod-account.js') }}?v={{ filemtime(public_path('assets/site/mod-account.js')) }}" defer></script>@endpush
@endonce
@if ($favType)
    @auth
        <form method="POST" action="{{ route('favourites.toggle', [$favType, $item->getKey()]) }}" class="fav-form {{ $favClass ?? '' }}" data-fav>
            @csrf
            <button type="submit" class="fav-btn {{ $favOn ? 'is-on' : '' }}" aria-pressed="{{ $favOn ? 'true' : 'false' }}" data-on-label="{{ __('In favourites') }}" data-off-label="{{ __('Add to favourites') }}">
                {!! icon('heart') !!}<span data-fav-label>{{ $favOn ? __('In favourites') : __('Add to favourites') }}</span>
            </button>
        </form>
    @else
        <a href="{{ route('favourites.go', [$favType, $item->getKey()]) }}" class="fav-btn {{ $favClass ?? '' }}" rel="nofollow">{!! icon('heart') !!}<span>{{ __('Add to favourites') }}</span></a>
    @endauth
@endif
