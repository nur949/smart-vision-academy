@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', $job->meta_title ?: $job->label().', '.$job->organisation)
@section('description', $job->meta_description ?: __(':title at :org. Qualification: :q. Deadline: :d.', ['title' => $job->label(), 'org' => $job->organisation, 'q' => \Illuminate\Support\Str::limit($job->qualification, 120), 'd' => $job->deadlineText() ?: __('Not stated')]))
@if ($preview && $job->status === 'draft')@push('robots')<meta name="robots" content="noindex">@endpush @endif

@php
    $open = $job->isOpen();
    $left = $job->daysLeft();
    $ld = $job->status === 'published' ? array_filter([
        '@'.'context' => 'https://schema.org', '@type' => 'JobPosting',
        'title' => $job->title,
        'description' => strip_tags((string) $job->responsibilities) ?: $job->qualification,
        'datePosted' => optional($job->published_on ?? $job->created_at)->toDateString(),
        'validThrough' => $job->closesAt()?->toIso8601String(),
        'employmentType' => strtoupper($job->employment_type),
        'hiringOrganization' => ['@type' => 'Organization', 'name' => $job->organisation],
        'jobLocation' => ['@type' => 'Place', 'address' => array_filter(['@type' => 'PostalAddress', 'addressLocality' => $job->location, 'addressCountry' => $job->country])],
        'qualifications' => $job->qualification,
        'totalJobOpenings' => $job->vacancies,
        'directApply' => $job->is_own,
    ]) : null;
@endphp
@if ($ld)@push('head')<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>@endpush @endif

@section('content')
@include('site.jobs._nav')
<section class="jb-hero">
    <div class="container">
        <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> {!! icon('chevron-right') !!} <a href="{{ route('jobs.index') }}">{{ __('Jobs & Recruitment') }}</a> {!! icon('chevron-right') !!} <span>{{ $job->categoryLabel() }}</span></nav>
        @if ($preview)<p class="jb-preview">{!! icon('eye') !!} {{ $job->status === 'draft' ? __('Preview of a draft. Visitors cannot see this page yet.') : __('This listing is archived and kept for reference.') }}</p>@endif
        <div class="jb-card-tags">
            <span class="jb-cat jb-cat-{{ $job->category }}">{{ $job->categoryLabel() }}</span>
            <span class="jb-state {{ $open ? 'is-open' : 'is-closed' }}">{{ $open ? __('Open') : __('Closed') }}</span>
            @if ($job->is_own)<span class="jb-own">{{ $job->employer_id ? __('Apply on this site') : __('Smart Vision vacancy') }}</span>@endif
        </div>
        <h1>{{ $job->label() }}</h1>
        <p class="jb-hero-org">@if ($job->employer && $job->employer->isApproved())<a href="{{ $job->employer->url() }}">{{ $job->organisation }}</a> <span class="ep-verified" title="{{ __('Verified by Smart Vision Academy') }}">{!! icon('shield-check') !!}</span>@else{{ $job->organisation }}@endif</p>
        <ul class="jb-meta jb-hero-meta">
            @if ($job->location || $job->country)<li>{!! icon('map-pin') !!} {{ collect([$job->location, $job->country])->filter()->unique()->implode(', ') }}</li>@endif
            <li>{!! icon('briefcase') !!} {{ $job->typeLabel() }}</li>
            @if ($job->deadline_date)<li>{!! icon('calendar') !!} {{ __('Deadline') }}: {{ $job->deadlineText() }}</li>@endif
        </ul>
    </div>
</section>

<section class="page-body">
    <div class="container jb-detail">
        <div class="jb-main">
            <div class="jb-block">
                <h2>{{ __('Role and responsibilities') }}</h2>
                @if ($job->responsibilities)<div class="prose">{!! $job->responsibilities !!}</div>@else<p class="jb-muted">{{ __('The employer did not publish a description. See the original circular.') }}</p>@endif
            </div>

            <div class="jb-block">
                <h2>{{ __('Who can apply') }}</h2>
                <dl class="jb-facts">
                    <div><dt>{{ __('Qualification') }}</dt><dd>{{ $job->qualification }}@if ($job->qualification_detail)<span class="jb-pre">{{ $job->qualification_detail }}</span>@endif</dd></div>
                    <div><dt>{{ __('Experience') }}</dt><dd>{{ $job->experience_text ?: ($job->experience_years ? __(':n years', ['n' => num((float) $job->experience_years)]) : __('Not required or not stated')) }}</dd></div>
                    @if ($job->vacancies)<div><dt>{{ __('Number of posts') }}</dt><dd>{{ num($job->vacancies) }}</dd></div>@endif
                    <div><dt>{{ __('Employment type') }}</dt><dd>{{ $job->typeLabel() }}</dd></div>
                    @if ($job->salaryVisible())<div><dt>{{ __('Salary') }}</dt><dd>{{ $job->salary_text }}</dd></div>@endif
                    @if ($job->benefits)<div><dt>{{ __('Benefits') }}</dt><dd class="jb-pre">{{ $job->benefits }}</dd></div>@endif
                </dl>
                <p class="jb-muted small">{{ __('Check that your qualification and registration match the circular exactly. A similar job title alone does not make you eligible.') }}</p>
            </div>

            <div class="jb-block">
                <h2>{{ __('Original circular and application instructions') }}</h2>
                @if ($job->attachment && $job->attachment_authorised)
                    @if (str_ends_with(strtolower($job->attachment), '.pdf'))
                        <div class="jb-circular-v">@include('site.partials.pdf-viewer', ['src' => media($job->attachment), 'download' => media($job->attachment), 'title' => __('Original circular')])</div>
                    @else
                        <img class="jb-circular-img" src="{{ media($job->attachment) }}" alt="{{ __('Original circular') }}" loading="lazy">
                    @endif
                @endif
                @if ($job->apply_instructions)<div class="jb-instructions jb-pre">{{ $job->apply_instructions }}</div>@endif
                <ul class="jb-source">
                    @if ($job->source_url)<li>{!! icon('external') !!} <a href="{{ $job->source_url }}" target="_blank" rel="noopener noreferrer nofollow">{{ __('Open the original circular') }}</a></li>@endif
                    <li>{{ __('Source') }}: {{ $job->source_name ?: $job->organisation }}</li>
                    @if ($job->published_on)<li>{{ __('Published') }}: {{ local_date($job->published_on) }}</li>@endif
                    @if ($job->last_checked_on)<li>{{ __('Last checked') }}: {{ local_date($job->last_checked_on) }}</li>@endif
                </ul>
            </div>

            <details class="jb-block jb-report">
                <summary>{!! icon('flag') !!} {{ __('Report a problem with this listing') }}</summary>
                <form method="POST" action="{{ route('jobs.report', $job->slug) }}" class="jb-report-form">
                    @csrf
                    <label class="field"><span>{{ __('What is wrong?') }}</span>
                        <select name="reason" class="select" required>
                            @foreach (\App\Models\JobReport::REASONS as $k => $l)<option value="{{ $k }}">{{ __($l) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field"><span>{{ __('Details (optional)') }}</span><textarea name="message" class="textarea" rows="3" maxlength="1000" placeholder="{{ __('For example: the deadline was extended to 30 November') }}"></textarea></label>
                    <button class="btn btn-outline btn-sm">{{ __('Send report') }}</button>
                </form>
            </details>
        </div>

        <aside class="jb-side">
            <div class="jb-apply">
                <h2>{{ __('Application summary') }}</h2>
                <p class="jb-deadline">
                    <small>{{ __('Deadline') }}</small>
                    <b>{{ $job->deadlineText() ?: __('Not stated') }}</b>
                    @if ($job->deadline_date && ! $job->hasExactClosingTime())<span class="jb-muted small">{{ __('The source gives a date only, no closing time.') }}</span>@endif
                    @if ($job->deadline_extended_from)<span class="jb-ext">{{ __('Deadline extended from :d', ['d' => local_date($job->deadline_extended_from)]) }}</span>@endif
                    @if ($open && $left !== null && $left <= 7)<em>{{ $left === 0 ? __('Closes today') : __(':n days left', ['n' => num($left)]) }}</em>@endif
                </p>
                <p class="jb-method">{!! icon('send') !!} {{ __(\App\Models\JobPost::APPLY_METHODS[$job->apply_method] ?? $job->apply_method) }}</p>

                @if (! $open)
                    <button class="btn btn-block" disabled>{{ __('Applications closed') }}</button>
                @elseif ($job->is_own)
                    @auth
                        @if ($myApplication && $myApplication->isSubmitted())
                            <a href="{{ route('jobs.applied', $job->slug) }}" class="btn btn-primary btn-block">{{ __('View my application') }}</a>
                        @else
                            <a href="{{ route('jobs.apply', $job->slug) }}" class="btn btn-primary btn-block">{{ $myApplication ? __('Continue my application') : __('Apply now') }} {!! icon('arrow-right') !!}</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-block">{{ __('Log in to apply') }}</a>
                    @endauth
                @elseif ($job->apply_url && in_array($job->apply_method, ['online', 'in_person'], true))
                    <a href="{{ $job->apply_url }}" class="btn btn-primary btn-block" target="_blank" rel="noopener noreferrer nofollow">{{ __('Apply on original website') }} {!! icon('arrow-up-right') !!}</a>
                    <p class="jb-muted small">{{ __('Opens the employer page. Your application is made there, not on this site.') }}</p>
                @else
                    <p class="jb-muted small">{{ __('Follow the application instructions above. Your application is sent to the employer, not to us.') }}</p>
                @endif

                @auth
                    <form method="POST" action="{{ route('jobs.save', $job->slug) }}" x-data="jobSave" data-saved="{{ $save ? '1' : '0' }}" @submit.prevent="toggle">
                        @csrf
                        <button type="submit" class="btn btn-outline btn-block jb-save" :class="savedClass" :aria-pressed="pressed">{!! icon('heart') !!} <span x-text="label">{{ $save ? __('Saved') : __('Save job') }}</span></button>
                    </form>
                    @if ($save)<a href="{{ route('jobs.tracker') }}" class="jb-track-link">{{ __('Track it in My Applications') }} {!! icon('arrow-right') !!}</a>@endif
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-block">{!! icon('heart') !!} {{ __('Log in to save this job') }}</a>
                @endauth
            </div>

            <div class="jb-prep">
                <h2>{{ __('Prepare for this job') }}</h2>
                <a href="{{ route('jobs.resources') }}">{!! icon('file-text') !!} {{ __('CV templates and cover letters') }}</a>
                @if (Route::has('qb.papers'))<a href="{{ route('qb.papers') }}">{!! icon('clipboard') !!} {{ __('Previous recruitment questions') }}</a>@endif
                @if (Route::has('exams.index'))<a href="{{ route('exams.index') }}">{!! icon('timer') !!} {{ __('Free model tests') }}</a>@endif
                @if (Route::has('resources.index'))<a href="{{ route('resources.index') }}">{!! icon('book-open') !!} {{ __('Interview and CV guides') }}</a>@endif
                @foreach ($courses as $c)<a href="{{ $c->url() }}">{!! icon('graduation') !!} {{ $c->label() }}</a>@endforeach
            </div>
        </aside>
    </div>

    @if ($similar->isNotEmpty())
        <div class="container jb-similar">
            <h2>{{ __('Similar open jobs') }}</h2>
            @foreach ($similar as $other)@include('site.jobs._card', ['job' => $other, 'savedIds' => []])@endforeach
        </div>
    @endif
</section>
@endsection
