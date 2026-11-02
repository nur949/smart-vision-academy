{{-- "Join your batch group" buttons for the course page. Expects $enrollment. Batch links override course links. --}}
@php $groupLinks = \App\Support\BatchGroups::for($enrollment); @endphp
@if ($groupLinks)
    @once
        @push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
    @endonce
    <div class="cm-groups" role="group" aria-label="{{ __('Join your batch group') }}">
        <span class="cm-groups-l">{!! icon('users') !!} {{ __('Join your batch group') }}</span>
        @foreach ($groupLinks as $l)
            <a href="{{ $l['url'] }}" target="_blank" rel="noopener nofollow" class="tbtn tbtn-sm cm-g-{{ \Illuminate\Support\Str::before($l['key'], '_') }}">{!! icon($l['icon']) !!} {{ __($l['label']) }}</a>
        @endforeach
    </div>
@endif
