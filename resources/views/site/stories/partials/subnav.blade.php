<nav class="blog-bar st-subnav" aria-label="{{ __('Success pages') }}">
    @foreach (['stories.index' => 'Stories and reviews', 'stories.success' => 'Success gallery', 'stories.timeline' => 'Year by year', 'stories.results' => 'Results in numbers'] as $r => $label)
        <a href="{{ route($r) }}" class="{{ request()->routeIs($r) ? 'active' : '' }}" @if (request()->routeIs($r)) aria-current="page" @endif>{{ __($label) }}</a>
    @endforeach
</nav>
