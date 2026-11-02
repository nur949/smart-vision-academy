<div class="tr-printbar no-print">
    <button type="button" class="btn btn-outline btn-sm" data-tr-print>{!! icon($printIcon ?? 'printer') !!} {{ __($printLabel ?? 'Print') }}</button>
    @if (! empty($printHint))<span class="muted small">{{ __($printHint) }}</span>@endif
</div>
