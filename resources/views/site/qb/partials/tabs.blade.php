@include('site.qb.partials.assets')
@include('site.qb.partials.pro-strip')
<div class="qx-tabs">
    <nav aria-label="{{ __('Question Bank') }}">
        @foreach ([
            'hub' => ['qb.hub', __('Question bank')],
            'institutions' => ['qb.institutions', __('Institution-wise')],
            'posts' => ['qb.posts', __('Post-wise')],
            'subjects' => ['qb.subjects', __('Subject-wise')],
            'models' => ['qb.models', __('Model tests')],
            'papers' => ['qb.papers', __('PDF papers')],
        ] as $key => [$route, $label])
            <a href="{{ route($route) }}" class="{{ ($active ?? '') === $key ? 'active' : '' }}" @if (($active ?? '') === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('qb.papers') }}" role="search">
        {!! icon('search') !!}
        <input type="search" name="q" value="{{ request()->routeIs('qb.papers') ? request('q') : '' }}" maxlength="120" placeholder="{{ __('Search question bank') }}" aria-label="{{ __('Search question bank') }}">
    </form>
</div>
