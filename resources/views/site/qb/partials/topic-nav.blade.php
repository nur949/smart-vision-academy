<nav class="qx-topicnav" aria-label="{{ __('Topics') }}">
    @if ($prevTopic !== null)<a href="{{ request()->fullUrlWithQuery(['topic' => $prevTopic, 'page' => null]) }}" rel="prev">{!! icon('chevron-left') !!}<span>{{ __('Previous topic') }}: {{ $prevTopic }}</span></a>@endif
    @if ($nextTopic !== null)<a href="{{ request()->fullUrlWithQuery(['topic' => $nextTopic, 'page' => null]) }}" class="qx-next" rel="next"><span>{{ __('Next topic') }}: {{ $nextTopic }}</span>{!! icon('chevron-right') !!}</a>@endif
</nav>
