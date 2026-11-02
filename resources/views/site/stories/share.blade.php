@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Share your result'))
@push('robots')<meta name="robots" content="noindex">@endpush
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success gallery' => route('stories.success'), 'Share your result' => null], 'title' => 'Share your result', 'text' => 'Passed your exam? Add it to the success gallery. The Academy checks every entry first.'])
<section class="page-body"><div class="container st-form-wrap">
<form method="POST" action="{{ route('stories.share.store') }}" enctype="multipart/form-data" class="form-card st-form">
    @csrf
    @include('site.partials.errors')
    @if ($pending)<p class="st-note-box">{{ trans_choice('{1} You have one result waiting for review.|[2,*] You have :count results waiting for review.', $pending, ['count' => num($pending)]) }}</p>@endif

    <div class="form-row">
        <div class="field">
            <label for="ss_exam">{{ __('Exam') }} <span class="req">*</span></label>
            <select class="select" id="ss_exam" name="exam" required>
                <option value="">{{ __('Choose the exam') }}</option>
                @foreach (\App\Models\SuccessEntry::EXAMS as $k => $l)<option value="{{ $k }}" @selected(old('exam') === $k)>{{ __($l) }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="ss_year">{{ __('Year') }} <span class="req">*</span></label>
            <select class="select" id="ss_year" name="year" required>
                @foreach ($years as $y)<option value="{{ $y }}" @selected((int) old('year', $years[0]) === $y)>{{ num($y) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="ss_result">{{ __('Result') }} <span class="req">*</span></label>
            <input class="input" id="ss_result" name="result" value="{{ old('result') }}" required maxlength="160" placeholder="{{ __('For example: Passed, or Selected for Senior Staff Nurse') }}">
        </div>
        <div class="field">
            <label for="ss_merit">{{ __('Merit position (if any)') }}</label>
            <input class="input" id="ss_merit" name="merit_position" type="number" min="1" inputmode="numeric" value="{{ old('merit_position') }}">
        </div>
    </div>
    <div class="form-row">
        <div class="field">
            <label for="ss_course">{{ __('Course you took with us') }}</label>
            <select class="select" id="ss_course" name="course_id">
                <option value="">{{ __('Not listed') }}</option>
                @foreach ($courses as $c)<option value="{{ $c->id }}" @selected((int) old('course_id') === $c->id)>{{ $c->title }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="ss_batch">{{ __('Batch') }}</label>
            <input class="input" id="ss_batch" name="batch" value="{{ old('batch') }}" maxlength="120" placeholder="{{ __('For example: BNMC Evening Batch 2025') }}">
        </div>
    </div>
    <div class="field">
        <label for="ss_quote">{{ __('A few words for the next batch') }}</label>
        <textarea class="textarea" id="ss_quote" name="quote" maxlength="600" rows="4" placeholder="{{ __('What helped you most while preparing?') }}">{{ old('quote') }}</textarea>
    </div>
    <div class="field">
        <label for="ss_photo">{{ __('Photo (optional)') }}</label>
        <input class="input" id="ss_photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        <small class="st-help">{{ __('A clear face photo, JPG, PNG or WebP, up to 4 MB. Not shown if you choose anonymous.') }}</small>
    </div>

    <fieldset class="st-fieldset">
        <legend>{{ __('Where do you work now? (optional)') }}</legend>
        <div class="form-row st-row3">
            <div class="field"><label for="ss_pos">{{ __('Position') }}</label><input class="input" id="ss_pos" name="current_position" value="{{ old('current_position') }}" maxlength="160" placeholder="{{ __('Senior Staff Nurse') }}"></div>
            <div class="field"><label for="ss_inst">{{ __('Workplace') }}</label><input class="input" id="ss_inst" name="current_institution" value="{{ old('current_institution') }}" maxlength="160" placeholder="{{ __('Dhaka Medical College Hospital') }}"></div>
            <div class="field"><label for="ss_country">{{ __('Country') }}</label><input class="input" id="ss_country" name="country" value="{{ old('country') }}" maxlength="80" placeholder="{{ __('Bangladesh') }}"></div>
        </div>
    </fieldset>

    @include('site.stories.partials.name-choice', ['current' => 'full'])

    <label class="check st-consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('I agree that Smart Vision Academy may show this result, my photo and my words on its website and social pages.') }}</span></label>
    <button class="btn btn-primary btn-lg">{!! icon('send') !!} {{ __('Submit for review') }}</button>
</form>
</div></section>
@endsection
