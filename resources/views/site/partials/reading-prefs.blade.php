<h3>{{ __('Text size') }}</h3>
<div class="rp-sizes" role="group" aria-label="{{ __('Text size') }}">
    <button type="button" data-font-size="sm" aria-pressed="false" aria-label="{{ __('Small text') }}">{{ is_bn() ? 'ক' : 'A' }}</button>
    <button type="button" data-font-size="md" aria-pressed="true" aria-label="{{ __('Normal text') }}">{{ is_bn() ? 'ক' : 'A' }}</button>
    <button type="button" data-font-size="lg" aria-pressed="false" aria-label="{{ __('Large text') }}">{{ is_bn() ? 'ক' : 'A' }}</button>
</div>
<button type="button" class="rp-row" data-theme-toggle aria-pressed="false">{!! icon('sun') !!} <span data-theme-label>{{ __('Light mode') }}</span></button>
<button type="button" class="rp-row" data-push-toggle hidden>{!! icon('bell') !!} <span data-push-label>{{ __('Turn on notifications') }}</span></button>
