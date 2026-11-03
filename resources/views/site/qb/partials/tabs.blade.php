@pushOnce('head', 'mod-qbx-css')
<link rel="stylesheet" href="{{ asset('assets/site/qb.css') }}?v={{ filemtime(public_path('assets/site/qb.css')) }}">
<link rel="stylesheet" data-night href="{{ asset('assets/site/ph-qb.css') }}?v={{ filemtime(public_path('assets/site/ph-qb.css')) }}">
<link rel="stylesheet" href="{{ asset('assets/site/mod-qbx.css') }}?v={{ filemtime(public_path('assets/site/mod-qbx.css')) }}">
@endPushOnce
@pushOnce('alpine', 'mod-qbx-js')
<script src="{{ asset('assets/site/mod-qbx.js') }}?v={{ filemtime(public_path('assets/site/mod-qbx.js')) }}" defer></script>
@endPushOnce
<div class="qx-tabs">
    <nav aria-label="{{ __('Question Bank') }}">
        @foreach ([
            'hub' => ['qb.hub', __('Question bank')],
            'institutions' => ['qb.institutions', __('By institution')],
            'posts' => ['qb.posts', __('By post')],
            'subjects' => ['qb.subjects', __('By subject')],
            'models' => ['qb.models', __('Model tests')],
            'papers' => ['qb.papers', __('PDF papers')],
        ] as $key => [$route, $label])
            <a href="{{ route($route) }}" class="{{ ($active ?? '') === $key ? 'active' : '' }}" @if (($active ?? '') === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</div>
