@include('site.qb.partials.assets')
@include('site.qb.partials.pro-strip')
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
