@pushOnce('head', 'mod-stories-css')
<link rel="stylesheet" href="{{ asset('assets/site/mod-stories.css') }}?v={{ filemtime(public_path('assets/site/mod-stories.css')) }}">
@endPushOnce
@pushOnce('alpine', 'mod-stories-js')
<script src="{{ asset('assets/site/mod-stories.js') }}?v={{ filemtime(public_path('assets/site/mod-stories.js')) }}" defer></script>
@endPushOnce
