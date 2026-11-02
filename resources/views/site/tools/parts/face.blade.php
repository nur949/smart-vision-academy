@php
    // Mouth curve runs from a wide smile at 0 to a deep frown at 10.
    $curve = 9 - $level * 1.8;
    $brow = $level >= 6;
@endphp
<svg class="tl-face-svg" viewBox="0 0 48 48" width="48" height="48" aria-hidden="true" focusable="false">
    <circle cx="24" cy="24" r="21" fill="none" stroke="currentColor" stroke-width="2"/>
    <circle cx="17" cy="19" r="2.2" fill="currentColor"/>
    <circle cx="31" cy="19" r="2.2" fill="currentColor"/>
    @if ($brow)
        <path d="M12 13 L20 15 M36 13 L28 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
    @endif
    <path d="M15 {{ 32 - $curve / 2 }} Q24 {{ 32 + $curve }} 33 {{ 32 - $curve / 2 }}" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
    @if ($level === 10)
        <path d="M15 23 L14 29 M33 23 L34 29" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
    @endif
</svg>
