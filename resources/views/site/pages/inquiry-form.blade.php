{{-- Shared inquiry form. Pass $department (fixed) or let the visitor choose. --}}
<form method="POST" action="{{ route('inquiry') }}" class="form-card" x-data="ajaxForm" @submit.prevent="submit">
    @csrf
    <div class="alert alert-success" x-show="done" x-text="message" x-cloak></div>
    <div class="alert alert-error" x-show="hasError" x-text="errorText" x-cloak></div>
    @include('site.partials.errors')
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    @if (! empty($heading))<h2 style="font-size:1.3rem">{{ __($heading) }}</h2>@endif
    @if (! empty($department))
        <input type="hidden" name="department" value="{{ $department }}">
    @else
        <div class="field">
            <label for="department">{{ __('I want to talk about') }}</label>
            <select class="select" id="department" name="department">@foreach (\App\Models\Taxonomy::DEPARTMENTS as $k => $l)<option value="{{ $k }}" @selected(old('department', request('dept')) === $k)>{{ __($l) }}</option>@endforeach</select>
        </div>
    @endif
    <div class="form-row">
        <div class="field"><label for="iq_name">{{ __('Name') }} <span class="req">*</span></label><input class="input" id="iq_name" name="name" value="{{ old('name', auth()->user()?->name) }}" required></div>
        <div class="field"><label for="iq_phone">{{ __('Mobile') }} <span class="req">*</span></label><input class="input" id="iq_phone" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" required inputmode="tel"></div>
    </div>
    <div class="field"><label for="iq_email">{{ __('Email') }}</label><input type="email" class="input" id="iq_email" name="email" value="{{ old('email', auth()->user()?->email) }}"></div>
    @if (! empty($serviceId))<input type="hidden" name="consultancy_service_id" value="{{ $serviceId }}">@endif
    @if (! empty($trainingId))<input type="hidden" name="training_id" value="{{ $trainingId }}">@endif
    @if (! empty($detailed))
        <div class="field"><label for="iq_qual">{{ __('Qualification / profession') }}</label><input class="input" id="iq_qual" name="qualification" value="{{ old('qualification') }}" placeholder="{{ __('For example: B.Sc Nursing, Senior Staff Nurse') }}"></div>
        <div class="form-row">
            <div class="field"><label for="iq_pc">{{ __('Preferred contact') }}</label><select class="select" id="iq_pc" name="preferred_contact"><option value="phone">{{ __('Phone call') }}</option><option value="whatsapp">WhatsApp</option><option value="email">{{ __('Email') }}</option><option value="online">{{ __('Online meeting') }}</option><option value="campus">{{ __('Campus visit') }}</option></select></div>
            <div class="field"><label for="iq_pt">{{ __('Preferred time') }}</label><input class="input" id="iq_pt" name="preferred_time" value="{{ old('preferred_time') }}" placeholder="{{ __('For example: weekday evening') }}"></div>
        </div>
        <p class="small muted">{{ __('A preferred time is a request. Our team confirms the appointment.') }}</p>
    @endif
    <div class="field"><label for="iq_subject">{{ __('Subject') }}</label><input class="input" id="iq_subject" name="subject" value="{{ old('subject', $subject ?? '') }}"></div>
    <div class="field"><label for="iq_message">{{ ! empty($detailed) ? __('Your goal or question') : __('Message') }} <span class="req">*</span></label><textarea class="textarea" id="iq_message" name="message" required>{{ old('message') }}</textarea></div>
    <button class="btn btn-primary btn-lg" :disabled="busy">{!! icon('send') !!} {{ ! empty($detailed) ? __('Submit enquiry') : __('Send message') }}</button>
</form>
