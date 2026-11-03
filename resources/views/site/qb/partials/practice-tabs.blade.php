@include('site.qb.partials.assets')
@include('site.qb.partials.pro-strip')
<nav class="qx-ptabs" aria-label="{{ __('Practice') }}">
    <a href="{{ route('qb.fast') }}" class="{{ $active === 'fast' ? 'active' : '' }}" @if ($active === 'fast') aria-current="page" @endif>{{ __('Fast Practice') }}</a>
    <a href="{{ route('practice.index') }}" class="{{ $active === 'mock' ? 'active' : '' }}" @if ($active === 'mock') aria-current="page" @endif>{{ __('Mock Test') }}</a>
</nav>
