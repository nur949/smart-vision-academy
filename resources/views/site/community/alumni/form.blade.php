{{-- Alumni self-submission. Every entry waits for admin approval. --}}
@php $me = auth()->user(); @endphp
<form method="POST" action="{{ route('alumni.submit') }}" enctype="multipart/form-data" class="form-card cm-al-form" id="add">
    @csrf
    @include('site.partials.errors')
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" class="cm-hp" aria-hidden="true">
    <h3>{{ __('Tell us where you are now') }}</h3>
    <div class="form-row">
        <div class="field"><label for="al-name">{{ __('Full name') }} <span class="req">*</span></label><input class="input" id="al-name" name="name" value="{{ old('name', $me?->name) }}" required maxlength="120"></div>
        <div class="field"><label for="al-phone">{{ __('Mobile') }} <span class="req">*</span></label><input class="input" id="al-phone" name="phone" value="{{ old('phone', $me?->phone) }}" required inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX"><div class="hint">{{ __('Only for our team to verify. Never shown.') }}</div></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="al-pos">{{ __('Current position') }} <span class="req">*</span></label><input class="input" id="al-pos" name="current_position" value="{{ old('current_position') }}" required maxlength="160" placeholder="{{ __('For example: Senior Staff Nurse') }}"></div>
        <div class="field"><label for="al-inst">{{ __('Institution') }} <span class="req">*</span></label><input class="input" id="al-inst" name="institution" value="{{ old('institution') }}" required maxlength="200" placeholder="{{ __('For example: Dhaka Medical College Hospital') }}"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="al-city">{{ __('City') }}</label><input class="input" id="al-city" name="city" value="{{ old('city') }}" maxlength="100"></div>
        <div class="field"><label for="al-country">{{ __('Country') }} <span class="req">*</span></label><input class="input" id="al-country" name="country" value="{{ old('country', 'Bangladesh') }}" required maxlength="100"></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="al-exam">{{ __('Exam you passed') }}</label><input class="input" id="al-exam" name="exam_passed" value="{{ old('exam_passed') }}" maxlength="160" placeholder="{{ __('For example: BNMC licensing exam') }}"></div>
        <div class="field"><label for="al-year">{{ __('Year passed') }}</label><input class="input" type="number" id="al-year" name="passing_year" value="{{ old('passing_year') }}" min="1990" max="{{ now()->year + 1 }}" inputmode="numeric"></div>
    </div>
    <div class="field"><label for="al-batch">{{ __('Your batch at Smart Vision') }}</label><input class="input" id="al-batch" name="batch_label" value="{{ old('batch_label') }}" maxlength="80"></div>
    <div class="field"><label for="al-quote">{{ __('A line for the next batch') }}</label><textarea class="textarea" id="al-quote" name="quote" rows="3" maxlength="400">{{ old('quote') }}</textarea></div>
    <div class="field"><label for="al-photo">{{ __('Photo (optional)') }}</label><input type="file" class="input" id="al-photo" name="photo" accept="image/jpeg,image/png,image/webp"></div>
    <label class="cm-check"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('I agree that my name, photo, position and institution can be shown on this page.') }}</span></label>
    <button class="btn btn-primary mt-2">{!! icon('send') !!} {{ __('Send for approval') }}</button>
</form>
