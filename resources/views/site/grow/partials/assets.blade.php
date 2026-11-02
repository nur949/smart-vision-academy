{{-- Growth module CSS + JS, pushed once per page. Pass late => true from partials rendered by the layout itself (the head stack is already printed). --}}
@if (! empty($late))
    @pushOnce('alpine', 'grow-css-late')<link rel="stylesheet" href="{{ asset('assets/site/mod-grow.css') }}?v={{ filemtime(public_path('assets/site/mod-grow.css')) }}">@endPushOnce
@else
    @pushOnce('head', 'grow-css')<link rel="stylesheet" href="{{ asset('assets/site/mod-grow.css') }}?v={{ filemtime(public_path('assets/site/mod-grow.css')) }}">@endPushOnce
@endif
@pushOnce('alpine', 'grow-js')<script src="{{ asset('assets/site/mod-grow.js') }}?v={{ filemtime(public_path('assets/site/mod-grow.js')) }}" defer></script>@endPushOnce
