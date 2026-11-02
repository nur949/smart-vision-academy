{{-- Admission form block: referral or group code, account credit, full or installment payment. Fee math runs on the server (Grow\Offers). --}}
@php
    $growBalance = \App\Models\UserCredit::balance($user->id);
    $growRef = \App\Services\Grow\Offers::on('referral');
    $growGroup = \App\Services\Grow\Offers::on('group');
    $growCredit = \App\Services\Grow\Offers::on('credits') && $growBalance > 0;
    $growPlan = (bool) $course->allow_installments;
@endphp
@if (! $course->isFree() && ($growRef || $growGroup || $growCredit || $growPlan))
@include('site.grow.partials.assets')
<div class="grow-offers" x-data="growQuote" data-url="{{ route('grow.quote') }}" data-course="{{ $course->slug }}" @input="changed" @change="changed">
    <h3>{{ __('Discounts and payment plan') }}</h3>

    @if ($growRef || $growGroup)
        <div class="form-row">
            @if ($growRef)
                <div class="field">
                    <label for="referral_code">{{ __('Referral code (optional)') }}</label>
                    <input class="input @error('referral_code') is-invalid @enderror" id="referral_code" name="referral_code" value="{{ old('referral_code', request('ref')) }}" maxlength="20" autocomplete="off">
                    <div class="hint">{{ __('Got a code from a friend? Get :amount off.', ['amount' => setting('grow_referral_discount_type', 'fixed') === 'percent' ? num((float) setting('grow_referral_discount', 500)).'%' : money(setting('grow_referral_discount', 500))]) }}</div>
                    @error('referral_code')<div class="error-text">{{ $message }}</div>@enderror
                </div>
            @endif
            @if ($growGroup)
                <div class="field">
                    <label for="group_code">{{ __('Group code (optional)') }}</label>
                    <input class="input @error('group_code') is-invalid @enderror" id="group_code" name="group_code" value="{{ old('group_code') }}" maxlength="12" autocomplete="off">
                    <div class="hint">{{ __(':n friends together get :p% off each.', ['n' => num((int) setting('grow_group_min', 3)), 'p' => num((float) setting('grow_group_percent', 20))]) }}</div>
                    @error('group_code')<div class="error-text">{{ $message }}</div>@enderror
                </div>
            @endif
        </div>
        <p class="grow-note">{{ __('Use one code per admission: referral or group.') }}</p>
        @if ($growGroup)
            <button type="submit" form="grow-group-form" class="btn btn-outline btn-sm grow-group-btn">{!! icon('users') !!} {{ __('Coming with friends? Get a group code') }}</button>
        @endif
    @endif

    @if ($growCredit)
        <label class="check"><input type="checkbox" name="use_credits" value="1" @checked(old('use_credits', '1'))> <span>{{ __('Use my account credit (:amount available)', ['amount' => money($growBalance)]) }}</span></label>
    @endif

    @if ($growPlan)
        <div class="grow-plan" role="radiogroup" aria-label="{{ __('Payment plan') }}">
            <label><input type="radio" name="pay_plan" value="full" @checked(old('pay_plan', 'full') === 'full')><span><strong>{{ __('Pay in full') }}</strong><small>{{ __('One payment, classes open after verification') }}</small></span></label>
            <label><input type="radio" name="pay_plan" value="installments" @checked(old('pay_plan') === 'installments')><span><strong>{{ __('Pay in :n installments', ['n' => num((int) $course->installment_count)]) }}</strong><small>{{ __('First part now, the rest from your dashboard') }}</small></span></label>
        </div>
        @error('pay_plan')<div class="error-text">{{ $message }}</div>@enderror
    @endif

    <div class="grow-bill" aria-live="polite">
        <div><span>{{ __('Course fee') }}</span><span x-text="base">{{ money($course->price()) }}</span></div>
        <div x-show="hasPromo" style="display:none"><span>{{ __('Discount') }}</span><span x-text="promo"></span></div>
        <div x-show="hasCredits" style="display:none"><span>{{ __('Account credit') }}</span><span x-text="credits"></span></div>
        <div x-show="hasScholarship" style="display:none"><span>{{ __('Scholarship') }}</span><span x-text="scholarship"></span></div>
        <div><span>{{ __('Total fee') }}</span><span x-text="net">{{ money($course->price()) }}</span></div>
        <ul x-show="hasParts" style="display:none"><template x-for="line in parts"><li x-text="line"></li></template></ul>
        <div class="due"><span>{{ __('Pay now') }}</span><span x-text="dueNow">{{ money($course->price()) }}</span></div>
        <p class="grow-note" x-show="hasGroup" x-text="groupNote" style="display:none"></p>
        <p class="grow-err" x-show="hasError" x-text="error" style="display:none" role="alert"></p>
    </div>
</div>
@endif
