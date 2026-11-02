@php($boxId = $bxId ?? 'f-'.\Illuminate\Support\Str::slug($label).'-'.\Illuminate\Support\Str::random(4))
<div class="tr-box{{ ! empty($bxWide) ? ' tr-box-wide' : '' }}">
    <label for="{{ $boxId }}">{{ __($label) }}</label>
    @if (($bxRows ?? 0) > 0)
        <textarea id="{{ $boxId }}" class="textarea" rows="{{ $bxRows }}" @if (! empty($bxHint)) placeholder="{{ __($bxHint) }}" @endif></textarea>
    @else
        <input id="{{ $boxId }}" type="{{ $bxType ?? 'text' }}" class="input" @if (! empty($bxHint)) placeholder="{{ __($bxHint) }}" @endif>
    @endif
</div>
