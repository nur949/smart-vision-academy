@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-toolstudy.css') }}?v={{ filemtime(public_path('assets/site/mod-toolstudy.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-toolstudy.js') }}?v={{ filemtime(public_path('assets/site/mod-toolstudy.js')) }}" defer></script>@endpush
