<form method="POST" action="{{ $action }}" class="tr-diary-form">
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    @include('site.partials.errors')
    <div class="form-row-3">
        <div class="field"><label for="d-date">{{ __('Date') }} <span class="req">*</span></label><input type="date" id="d-date" name="entry_date" class="input" required value="{{ old('entry_date', optional($entry->entry_date)->toDateString()) }}"></div>
        <div class="field"><label for="d-ward">{{ __('Ward or unit') }}</label><input id="d-ward" name="ward" class="input" maxlength="120" value="{{ old('ward', $entry->ward) }}" placeholder="{{ __('For example: Labour ward') }}"></div>
        <div class="field"><label for="d-shift">{{ __('Shift') }}</label><select id="d-shift" name="shift" class="select"><option value="">{{ __('Choose') }}</option>@foreach (\App\Models\RotationDiaryEntry::SHIFTS as $k => $l)<option value="{{ $k }}" @selected(old('shift', $entry->shift) === $k)>{{ __($l) }}</option>@endforeach</select></div>
    </div>
    <div class="form-row">
        <div class="field"><label for="d-hospital">{{ __('Hospital') }}</label><input id="d-hospital" name="hospital" class="input" maxlength="160" value="{{ old('hospital', $entry->hospital) }}"></div>
        <div class="field"><label for="d-sup">{{ __('Supervisor or clinical teacher') }}</label><input id="d-sup" name="supervisor" class="input" maxlength="120" value="{{ old('supervisor', $entry->supervisor) }}"></div>
    </div>
    <div class="field"><label for="d-act">{{ __('What I did') }} <span class="req">*</span></label><textarea id="d-act" name="activities" class="textarea" rows="4" maxlength="5000" required placeholder="{{ __('Patients cared for (no names), procedures seen or done.') }}">{{ old('activities', $entry->activities) }}</textarea></div>
    <div class="field"><label for="d-skills">{{ __('Skills practised') }}</label><textarea id="d-skills" name="skills" class="textarea" rows="2" maxlength="3000">{{ old('skills', $entry->skills) }}</textarea></div>
    <div class="field"><label for="d-ref">{{ __('Reflection: what I learned and will do differently') }}</label><textarea id="d-ref" name="reflection" class="textarea" rows="3" maxlength="5000">{{ old('reflection', $entry->reflection) }}</textarea></div>
    <button class="btn btn-primary">{!! icon('check') !!} {{ __($submitLabel) }}</button>
</form>
