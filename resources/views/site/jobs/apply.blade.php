@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Apply: :t', ['t' => $job->label()]))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), $job->label() => $job->url(), 'Apply' => null], 'title' => __('Apply to :org', ['org' => $job->organisation]), 'text' => $job->label()])
@include('site.jobs._nav')

<section class="page-body">
    <div class="container jb-detail">
        <form method="POST" action="{{ route('jobs.apply.save', $job->slug) }}" enctype="multipart/form-data" class="jb-main jb-apply-form">
            @csrf
            <ol class="jb-steps" aria-label="{{ __('Steps') }}">
                <li class="is-done">{{ __('Your details') }}</li>
                <li class="{{ $application->cv_path ? 'is-done' : '' }}">{{ __('Upload CV') }}</li>
                <li>{{ __('Review and submit') }}</li>
            </ol>

            @if ($errors->any())<div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ __('Please fix the marked fields.') }}</span></div>@endif

            <div class="jb-block">
                <h2>{{ __('Your details') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Full name') }} *</span><input name="full_name" class="input" required maxlength="120" value="{{ old('full_name', $application->full_name) }}">@error('full_name')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Mobile number') }} *</span><input name="phone" class="input" required inputmode="tel" maxlength="20" value="{{ old('phone', $application->phone) }}">@error('phone')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Email') }}</span><input type="email" name="email" class="input" maxlength="150" value="{{ old('email', $application->email) }}">@error('email')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Current position') }}</span><input name="current_position" class="input" maxlength="150" value="{{ old('current_position', $application->current_position) }}"></label>
                    <label class="field"><span>{{ __('Highest qualification and registration') }} *</span><input name="qualification" class="input" maxlength="200" placeholder="{{ __('For example: BSc in Nursing, BNMC registered') }}" value="{{ old('qualification', $application->qualification) }}">@error('qualification')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Years of experience') }}</span><input type="number" name="experience_years" class="input" min="0" max="50" step="0.5" value="{{ old('experience_years', $application->experience_years) }}"></label>
                </div>
                <label class="field"><span>{{ __('Why you are a good fit (optional)') }}</span><textarea name="cover_note" class="textarea" rows="5" maxlength="3000">{{ old('cover_note', $application->cover_note) }}</textarea></label>
            </div>

            <div class="jb-block">
                <h2>{{ __('Upload CV') }}</h2>
                @if ($application->cv_path)<p class="jb-muted">{!! icon('check-circle') !!} {{ __('Uploaded: :name', ['name' => $application->cv_name]) }} · <a href="{{ route('jobs.application.cv', $application) }}">{{ __('Download') }}</a>. {{ __('Upload again only to replace it.') }}</p>@endif
                <label class="field"><span>{{ __('CV as PDF or Word, up to 5 MB') }}</span><input type="file" name="cv" class="input" accept=".pdf,.doc,.docx,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">@error('cv')<small class="err">{{ $message }}</small>@enderror</label>
                <p class="jb-muted small">{{ $job->employer_id ? __('Only :org can open your CV, for this vacancy. It is deleted after the recruitment ends.', ['org' => $job->organisation]) : __('Only the Academy recruitment team can open your CV. It is deleted after the recruitment ends, as set out in our privacy policy.') }} <a href="{{ route('jobs.resources') }}">{{ __('Need a template?') }}</a></p>
            </div>

            <div class="jb-block">
                <h2>{{ __('Review and submit') }}</h2>
                <label class="jb-check"><input type="checkbox" name="confirm" value="1" @checked(old('confirm'))> {{ __('The information above is correct and the CV is my own.') }}</label>
                @error('confirm')<small class="err">{{ __('Please confirm before you submit.') }}</small>@enderror
                <div class="jb-factions jb-factions-row">
                    <button type="submit" name="action" value="draft" class="btn btn-outline">{{ __('Save draft') }}</button>
                    <button type="submit" name="action" value="submit" class="btn btn-primary">{{ __('Submit application') }}</button>
                </div>
                <p class="jb-muted small">{{ __('You can apply once for each vacancy. After submitting, contact us to correct anything.') }}</p>
            </div>
        </form>

        <aside class="jb-side">
            <div class="jb-apply">
                <h2>{{ $job->label() }}</h2>
                <p class="jb-deadline"><small>{{ __('Deadline') }}</small><b>{{ $job->deadlineText() ?: __('Not stated') }}</b></p>
                <p class="jb-muted small">{{ $job->qualification }}</p>
                <a href="{{ $job->url() }}" class="jb-track-link">{{ __('Back to the job details') }}</a>
            </div>
        </aside>
    </div>
</section>
@endsection
