@pushOnce('head', 'mod-qbx-css')
<link rel="stylesheet" href="{{ asset('assets/site/qb.css') }}?v={{ filemtime(public_path('assets/site/qb.css')) }}">
<link rel="stylesheet" data-night href="{{ asset('assets/site/ph-qb.css') }}?v={{ filemtime(public_path('assets/site/ph-qb.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/site/mod-qbx.css') }}?v={{ filemtime(public_path('assets/site/mod-qbx.css')) }}">
@endPushOnce
@pushOnce('alpine', 'mod-qbx-js')
<script src="{{ asset('assets/site/mod-qbx.js') }}?v={{ filemtime(public_path('assets/site/mod-qbx.js')) }}" defer></script>
@endPushOnce
