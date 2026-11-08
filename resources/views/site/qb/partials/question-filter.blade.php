{{-- Question list view options: hide duplicates, sort, and shortcut pills. Each shortcut is ['set' => [query], 'label', 'icon', 'on']. --}}
@php
    $filtered = request()->boolean('dupes') || request()->filled('sort') || request()->filled('only');
    $reset = request()->fullUrlWithQuery(['dupes' => null, 'sort' => null, 'only' => null, 'page' => null]);
@endphp
<section class="qx-filter qx-qfilter" x-data="dropdown" :class="openClass">
    <button type="button" class="qx-ftoggle" @click="toggle" :aria-expanded="expanded">{{ __('Filter questions') }}@if ($filtered) <b class="qx-badge">{{ num(1) }}</b>@endif {!! icon('sliders') !!}</button>
    <form method="GET" action="{{ url()->current() }}" x-data="qxAutoSubmit" @change="submit">
        @foreach (request()->except(['dupes', 'sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <div class="qx-fhead"><strong>{!! icon('sliders') !!} {{ __('Filter') }}</strong>@if ($filtered)<a href="{{ $reset }}">{{ __('Reset') }}</a>@endif</div>
        <label class="qx-switch"><span>{{ __('Hide duplicates') }}</span><input type="checkbox" name="dupes" value="1" @checked(request()->boolean('dupes'))></label>
        <label><span>{{ __('Sort by') }}</span>
            <select name="sort" class="qx-select">
                <option value="">{{ $defaultSort ?? __('Original order') }}</option>
                <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest first') }}</option>
                <option value="newest" @selected(request('sort') === 'newest')>{{ __('Newest first') }}</option>
                <option value="repeated" @selected(request('sort') === 'repeated')>{{ __('Most repeated') }}</option>
            </select>
        </label>
        @if (! empty($shortcuts))
            <div class="qx-fgroup">
                <span>{{ __('Special') }}</span>
                <div class="qx-qf-short">
                    @foreach ($shortcuts as $sc)
                        <a href="{{ request()->fullUrlWithQuery(($sc['on'] ? array_map(fn () => null, $sc['set']) : $sc['set']) + ['page' => null]) }}" class="{{ $sc['on'] ? 'active' : '' }}" @if ($sc['on']) aria-current="true" @endif>{!! icon($sc['icon']) !!} {{ $sc['label'] }}</a>
                    @endforeach
                </div>
            </div>
        @endif
    </form>
</section>
