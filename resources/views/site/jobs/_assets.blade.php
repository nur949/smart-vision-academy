@once
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-jobs.css') }}?v={{ filemtime(public_path('assets/site/mod-jobs.css')) }}">@endpush
@push('alpine')<script src="{{ asset('assets/site/mod-jobs.js') }}?v={{ filemtime(public_path('assets/site/mod-jobs.js')) }}" defer></script>@endpush
@endonce
