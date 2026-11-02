<form method="GET" action="{{ url()->current() }}" class="tr-search no-print" role="search">
    {!! icon('search') !!}
    <label class="sr-only" for="tr-q">{{ __($label) }}</label>
    <input type="search" id="tr-q" name="q" value="{{ $q }}" maxlength="80" placeholder="{{ __($label) }}" class="input">
    <button class="btn btn-primary">{{ __('Search') }}</button>
    @if ($q !== '')<a href="{{ url()->current() }}" class="btn btn-outline">{{ __('Clear') }}</a>@endif
</form>
