{{-- Portal sub-menu: Find Jobs, Saved Jobs, My Applications, CV & Application Resources --}}
@include('site.jobs._assets')
<nav class="jb-sub" aria-label="{{ __('Jobs & Recruitment') }}">
    <div class="container">
        <a href="{{ route('jobs.index') }}" class="{{ request()->routeIs('jobs.index', 'jobs.show', 'jobs.apply', 'jobs.applied') ? 'active' : '' }}">{!! icon('search') !!} {{ __('Find Jobs') }}</a>
        <a href="{{ route('jobs.saved') }}" class="{{ request()->routeIs('jobs.saved') ? 'active' : '' }}">{!! icon('heart') !!} {{ __('Saved Jobs') }}</a>
        <a href="{{ route('jobs.tracker') }}" class="{{ request()->routeIs('jobs.tracker') ? 'active' : '' }}">{!! icon('clipboard-check') !!} {{ __('My Applications') }}</a>
        <a href="{{ route('jobs.resources', request()->routeIs('jobs.resources') ? request()->only('group') : []) }}" class="{{ request()->routeIs('jobs.resources*') ? 'active' : '' }}">{!! icon('file-text') !!} {{ __('CV & Application Resources') }}</a>
    </div>
</nav>
