{{-- How the student's name appears in public. Pass $current. --}}
<fieldset class="st-names">
    <legend>{{ __('Show my name as') }}</legend>
    @foreach (\App\Models\SuccessEntry::DISPLAY_MODES as $k => $label)
        <label class="st-name-opt"><input type="radio" name="display_mode" value="{{ $k }}" @checked(old('display_mode', $current ?? 'full') === $k)> <span>{{ __($label) }}</span></label>
    @endforeach
</fieldset>
