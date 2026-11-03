@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', $job->exists ? __('Edit job') : __('Post a job'))
@push('robots')<meta name="robots" content="noindex">@endpush

@php
    $plain = fn (?string $html) => trim(html_entity_decode(strip_tags(str_replace(['<br />', '<br>', '</p>'], ["\n", "\n", "\n\n"], (string) $html)), ENT_QUOTES));
    $paid = \App\Models\Employer::paidPosting();
    $live = $job->exists && $job->status === 'published';
@endphp

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Employer portal' => route('employer.dashboard'), 'My jobs' => route('employer.jobs'), ($job->exists ? 'Edit job' : 'Post a job') => null], 'title' => $job->exists ? 'Edit *job*' : 'Post a *job*', 'text' => $employer->company_name])
@include('site.employer._nav')

<section class="page-body">
    <div class="container jb-detail">
        <form method="POST" action="{{ $job->exists ? route('employer.jobs.update', $job) : route('employer.jobs.store') }}" class="jb-main jb-apply-form" x-data="employerJob" data-method="{{ old('apply_method', $job->apply_method ?: 'own') }}">
            @csrf
            @if ($job->exists) @method('PUT') @endif
            @if ($errors->any())<div class="flash flash-error" role="alert">{!! icon('alert') !!} <span>{{ __('Please fix the marked fields.') }}</span></div>@endif
            @if ($job->status === 'rejected' && $job->review_note)<div class="ep-banner ep-banner-rejected">{!! icon('alert') !!}<div><strong>{{ __('Not approved') }}</strong><p>{{ $job->review_note }}</p></div></div>@endif
            @if ($live)<div class="ep-banner">{!! icon('alert') !!}<div><strong>{{ __('This job is live') }}</strong><p>{{ __('Saving changes takes it offline until the Academy checks it again.') }}</p></div></div>@endif

            <div class="jb-block">
                <h2>{{ __('The job') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Job title') }} *</span><input name="title" class="input" required maxlength="200" value="{{ old('title', $job->title) }}" placeholder="{{ __('For example: Staff Nurse (ICU)') }}">@error('title')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Job title in Bangla') }}</span><input name="title_bn" class="input" maxlength="200" value="{{ old('title_bn', $job->title_bn) }}"></label>
                    <label class="field"><span>{{ __('Category') }} *</span>
                        <select name="category" class="select">@foreach (\App\Models\JobPost::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected(old('category', $job->category) === $k)>{{ __($l) }}</option>@endforeach</select>
                    </label>
                    <label class="field"><span>{{ __('Employment type') }} *</span>
                        <select name="employment_type" class="select">@foreach (\App\Models\JobPost::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('employment_type', $job->employment_type) === $k)>{{ __($l) }}</option>@endforeach</select>
                    </label>
                    <label class="field"><span>{{ __('Location') }}</span><input name="location" class="input" maxlength="120" value="{{ old('location', $job->location) }}" placeholder="{{ __('For example: Mirpur, Dhaka') }}"></label>
                    <label class="field"><span>{{ __('Country') }} *</span><input name="country" class="input" required maxlength="80" value="{{ old('country', $job->country) }}"></label>
                    <label class="field"><span>{{ __('Number of posts') }}</span><input type="number" name="vacancies" class="input" min="1" max="10000" value="{{ old('vacancies', $job->vacancies) }}"></label>
                    <label class="field"><span>{{ __('Salary (optional)') }}</span><input name="salary_text" class="input" maxlength="200" value="{{ old('salary_text', $job->salary_text) }}" placeholder="{{ __('For example: Tk 25,000 to 32,000 a month') }}"></label>
                </div>
                <label class="field"><span>{{ __('Role and responsibilities') }} *</span><textarea name="responsibilities" class="textarea" rows="7" maxlength="6000" placeholder="{{ __('What the person will do. Leave an empty line between paragraphs.') }}">{{ old('responsibilities', $plain($job->responsibilities)) }}</textarea>@error('responsibilities')<small class="err">{{ $message }}</small>@enderror</label>
                <label class="field"><span>{{ __('Benefits (optional)') }}</span><textarea name="benefits" class="textarea" rows="3" maxlength="2000">{{ old('benefits', $job->benefits) }}</textarea></label>
            </div>

            <div class="jb-block">
                <h2>{{ __('Who can apply') }}</h2>
                <label class="field"><span>{{ __('Qualification (short)') }} *</span><input name="qualification" class="input" required maxlength="255" value="{{ old('qualification', $job->qualification) }}" placeholder="{{ __('For example: Diploma in Nursing Science and Midwifery, BNMC registered') }}">@error('qualification')<small class="err">{{ $message }}</small>@enderror</label>
                <label class="field"><span>{{ __('Full eligibility (optional)') }}</span><textarea name="qualification_detail" class="textarea" rows="3" maxlength="3000">{{ old('qualification_detail', $job->qualification_detail) }}</textarea></label>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Minimum experience in years') }}</span><input type="number" name="experience_years" class="input" min="0" max="40" step="0.5" value="{{ old('experience_years', $job->experience_years) }}"></label>
                    <label class="field"><span>{{ __('Experience details') }}</span><input name="experience_text" class="input" maxlength="255" value="{{ old('experience_text', $job->experience_text) }}"></label>
                </div>
                <label class="field"><span>{{ __('Tags (comma separated)') }}</span><input name="tags" class="input" maxlength="300" value="{{ old('tags', implode(', ', $job->tags ?? [])) }}" placeholder="{{ __('For example: ICU, Staff Nurse, Night shift') }}"></label>
            </div>

            <div class="jb-block">
                <h2>{{ __('Deadline and how to apply') }}</h2>
                <div class="jb-form-grid">
                    <label class="field"><span>{{ __('Application deadline') }} *</span><input type="date" name="deadline_date" class="input" min="{{ now('Asia/Dhaka')->toDateString() }}" value="{{ old('deadline_date', $job->deadline_date?->toDateString()) }}">@error('deadline_date')<small class="err">{{ $message }}</small>@enderror</label>
                    <label class="field"><span>{{ __('Closing time (optional)') }}</span><input type="time" name="deadline_time" class="input" value="{{ old('deadline_time', $job->deadline_time ? substr($job->deadline_time, 0, 5) : null) }}"></label>
                </div>
                <fieldset class="ep-methods">
                    <legend>{{ __('How should people apply?') }}</legend>
                    @foreach (['own' => 'On this site: applicants send their details and CV to your dashboard', 'online' => 'On our own website or form', 'email' => 'By email', 'postal' => 'By post or by hand', 'in_person' => 'Walk-in interview'] as $k => $l)
                        <label class="cf-opt"><input type="radio" name="apply_method" value="{{ $k }}" @checked(old('apply_method', $job->apply_method ?: 'own') === $k) @change="pick"><span>{{ __($l) }}</span></label>
                    @endforeach
                </fieldset>
                <label class="field" x-show="needsUrl"><span>{{ __('Application page link') }}</span><input type="url" name="apply_url" class="input" maxlength="500" placeholder="https://" value="{{ old('apply_url', $job->apply_url) }}">@error('apply_url')<small class="err">{{ $message }}</small>@enderror</label>
                <label class="field" x-show="needsText"><span>{{ __('Application instructions') }}</span><textarea name="apply_instructions" class="textarea" rows="4" maxlength="3000" placeholder="{{ __('Email or postal address, subject line, documents to send, interview date and place') }}">{{ old('apply_instructions', $job->apply_instructions) }}</textarea>@error('apply_instructions')<small class="err">{{ $message }}</small>@enderror</label>
                <label class="field"><span>{{ __('Link to your published circular (optional)') }}</span><input type="url" name="source_url" class="input" maxlength="500" placeholder="https://" value="{{ old('source_url', $job->source_url) }}"></label>
            </div>

            <div class="jb-block">
                @if ($paid && ! $job->credit_used)
                    <p class="ep-free">{!! icon('wallet') !!} {{ __('Submitting uses 1 job post. You have :n left.', ['n' => num($employer->availablePosts())]) }} @if ($employer->availablePosts() < 1)<a href="{{ route('employer.packages') }}">{{ __('Get job posts') }}</a>@endif</p>
                    @if ($employer->availableFeatured() > 0)<label class="jb-check"><input type="checkbox" name="feature" value="1"> {{ __('Feature this job at the top of the list (uses 1 featured post, :n left)', ['n' => num($employer->availableFeatured())]) }}</label>@endif
                @elseif (! $paid)
                    <p class="ep-free">{!! icon('gift') !!} {{ __('Posting is free.') }}</p>
                @endif
                <div class="jb-factions jb-factions-row">
                    <button type="submit" name="action" value="draft" class="btn btn-outline">{{ __('Save draft') }}</button>
                    <button type="submit" name="action" value="submit" class="btn btn-primary" @disabled(! $employer->isApproved())>{{ (string) setting('employer_job_needs_approval', '1') === '1' ? __('Submit for approval') : __('Publish job') }}</button>
                </div>
                <p class="jb-muted small">{{ __('Post only real, open vacancies of your own organisation. Listings that mislead applicants are removed and the account suspended.') }}</p>
            </div>
        </form>

        <aside class="jb-side">
            @if ($job->exists)
                <div class="jb-apply">
                    <h2>{{ __('Status') }}</h2>
                    <p><span class="jb-status">{{ __(\App\Models\JobPost::STATUSES[$job->status] ?? $job->status) }}</span></p>
                    @if ($job->is_own)<a href="{{ route('employer.jobs.applicants', $job) }}" class="btn btn-outline btn-block">{!! icon('users') !!} {{ __('Applicants') }}</a>@endif
                    @if (in_array($job->status, ['published', 'pending'], true))
                        <form method="POST" action="{{ route('employer.jobs.close', $job) }}" data-confirm="{{ __('Close this job? People who saved it can still read it.') }}">@csrf<button class="btn btn-outline btn-block">{{ __('Close this job') }}</button></form>
                    @endif
                </div>
            @endif
            <div class="jb-prep">
                <h2>{{ __('Tips for a good post') }}</h2>
                <p class="jb-muted small">{{ __('Write the exact qualification and registration you need. Give a clear deadline. Say how and where to apply. Mention the salary if you can; posts with a salary get more applicants.') }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
