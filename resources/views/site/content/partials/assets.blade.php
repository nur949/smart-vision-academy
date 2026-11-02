@once
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-content.css') }}?v={{ filemtime(public_path('assets/site/mod-content.css')) }}">@endpush
@endonce
@if (! empty($js))
@once
@push('alpine')<script src="{{ asset('assets/site/mod-content.js') }}?v={{ filemtime(public_path('assets/site/mod-content.js')) }}" defer></script>@endpush
@endonce
@endif
