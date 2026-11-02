{{-- Care plan builder. Used on the public tool page and in My care plans. Needs $library; $plan, $action and $method are optional. --}}
@php
    $planData = collect(\App\Models\CarePlan::FIELDS)->mapWithKeys(fn ($f) => [$f => (string) old($f, $plan?->{$f} ?? '')])->all();
@endphp
<div class="tr-cp" x-data="trCarePlan" data-library="{{ json_encode($library, JSON_UNESCAPED_UNICODE) }}" data-plan="{{ json_encode($planData, JSON_UNESCAPED_UNICODE) }}">
    <form method="POST" action="{{ $action ?? '#' }}" class="tr-cp-form no-print" @if (empty($action)) data-tr-nosubmit @endif>
        @if (! empty($action))@csrf @if (($method ?? 'POST') !== 'POST') @method($method) @endif @endif
        @include('site.partials.errors')
        <div class="tr-grid2">
            <div class="field"><label for="cp-title">{{ __('Plan title') }} <span class="req">*</span></label><input id="cp-title" name="title" class="input" maxlength="200" required x-model="title" value="{{ $planData['title'] }}" placeholder="{{ __('For example: Post-operative care, appendicectomy') }}"></div>
            <div class="field"><label for="cp-patient">{{ __('Patient summary') }}</label><input id="cp-patient" name="patient_summary" class="input" maxlength="255" x-model="patient_summary" value="{{ $planData['patient_summary'] }}" placeholder="{{ __('Age, sex, ward, main problem. No names.') }}"></div>
        </div>
        <div class="field"><label for="cp-assessment">{{ __('1. Assessment') }}</label><textarea id="cp-assessment" name="assessment" class="textarea" rows="4" maxlength="5000" x-model="assessment" placeholder="{{ __('What the patient says (subjective) and what you observe and measure (objective).') }}">{{ $planData['assessment'] }}</textarea></div>
        <div class="field">
            <label for="cp-dx-pick">{{ __('2. Nursing diagnosis') }}</label>
            <select id="cp-dx-pick" name="diagnosis_entry_id" class="select" x-model="diagnosis_entry_id" @change="pickDiagnosis">
                <option value="">{{ __('Pick from the diagnosis library or write your own below') }}</option>
                @foreach ($library as $d)<option value="{{ $d['id'] }}" @selected((string) $planData['diagnosis_entry_id'] === (string) $d['id'])>{{ $d['title'] }}</option>@endforeach
            </select>
            <div class="hint">{{ __('Picking a diagnosis fills the statement, goal, interventions and rationale. Edit them to fit your patient.') }}</div>
            <textarea id="cp-dx" name="diagnosis" class="textarea mt-2" rows="3" maxlength="5000" x-model="diagnosis" aria-label="{{ __('Diagnosis statement') }}" placeholder="{{ __('Problem related to cause as evidenced by signs.') }}">{{ $planData['diagnosis'] }}</textarea>
        </div>
        <div class="field"><label for="cp-goals">{{ __('3. Goals and expected outcomes') }}</label><textarea id="cp-goals" name="goals" class="textarea" rows="3" maxlength="5000" x-model="goals" placeholder="{{ __('Specific, measurable and with a time frame.') }}">{{ $planData['goals'] }}</textarea></div>
        <div class="tr-grid2">
            <div class="field"><label for="cp-int">{{ __('4. Interventions') }}</label><textarea id="cp-int" name="interventions" class="textarea" rows="6" maxlength="5000" x-model="interventions" placeholder="{{ __('One intervention per line.') }}">{{ $planData['interventions'] }}</textarea></div>
            <div class="field"><label for="cp-rat">{{ __('5. Rationale') }}</label><textarea id="cp-rat" name="rationale" class="textarea" rows="6" maxlength="5000" x-model="rationale" placeholder="{{ __('The reason for each intervention, on the same line number.') }}">{{ $planData['rationale'] }}</textarea></div>
        </div>
        <div class="field"><label for="cp-eval">{{ __('6. Evaluation') }}</label><textarea id="cp-eval" name="evaluation" class="textarea" rows="3" maxlength="5000" x-model="evaluation" placeholder="{{ __('Was the goal met, partly met or not met? What changes next?') }}">{{ $planData['evaluation'] }}</textarea></div>
        <div class="tr-actions">
            @if (! empty($action))
                <button class="btn btn-primary">{!! icon('check') !!} {{ __($submitLabel ?? 'Save care plan') }}</button>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline">{!! icon('log-in') !!} {{ __('Log in to save plans') }}</a>
            @endif
            <button type="button" class="btn btn-outline" data-tr-print>{!! icon('printer') !!} {{ __('Print or save as PDF') }}</button>
        </div>
    </form>

    <div class="tr-sheet tr-cp-sheet" aria-label="{{ __('Print preview') }}">
        @include('site.toolref.partials.sheet-head', ['sheetTitle' => 'Nursing care plan'])
        <h2 class="tr-cp-title" x-text="title"></h2>
        <p class="tr-cp-meta"><b>{{ __('Patient') }}:</b> <span x-text="patient_summary"></span></p>
        <section><h3>{{ __('Assessment') }}</h3><p class="tr-pre" x-text="assessment"></p></section>
        <section><h3>{{ __('Nursing diagnosis') }}</h3><p class="tr-pre" x-text="diagnosis"></p></section>
        <section><h3>{{ __('Goals and expected outcomes') }}</h3><p class="tr-pre" x-text="goals"></p></section>
        <section>
            <h3>{{ __('Interventions and rationale') }}</h3>
            <table class="tr-table tr-cp-table">
                <thead><tr><th>{{ __('Intervention') }}</th><th>{{ __('Rationale') }}</th></tr></thead>
                <tbody><template x-for="row in rows" :key="row.n"><tr><td x-text="row.i"></td><td x-text="row.r"></td></tr></template></tbody>
            </table>
        </section>
        <section><h3>{{ __('Evaluation') }}</h3><p class="tr-pre" x-text="evaluation"></p></section>
        <p class="tr-sign">{{ __('Student') }}: ____________________ &nbsp; {{ __('Date') }}: ____________ &nbsp; {{ __('Clinical teacher') }}: ____________________</p>
    </div>
</div>
