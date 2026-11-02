{{-- Author chip. Expects $user (nullable), $label and $seniors. --}}
<div class="cm-author">
    <span class="cm-av" aria-hidden="true">@if ($user?->avatar)<img src="{{ media($user->avatar) }}" alt="" loading="lazy">@else{{ initials($user?->name ?? '?') }}@endif</span>
    <span>
        <small>{{ $label }}</small>
        <strong>{{ $user?->name ?? __('Former member') }}@if ($user && isset($seniors[$user->id]))<span class="cm-senior" title="{{ __(':n accepted answers', ['n' => num($seniors[$user->id])]) }}">{{ __('Senior') }}</span>@endif</strong>
    </span>
</div>
