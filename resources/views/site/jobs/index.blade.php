@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Jobs & Career Opportunities'))
@section('description', __('Verified job openings for nurses, midwives and health professionals in Bangladesh and abroad, with the deadline and a link to the original application.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => null], 'title' => 'Jobs & *Career Opportunities*', 'text' => 'For nurses, midwives and roles open to their qualifications and experience. Every listing links to the original application.'])
@include('site.jobs._nav')

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <nav class="tl-chips jb-chips" aria-label="{{ __('Job categories') }}">
            <a href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}" class="{{ empty($f['category']) ? 'active' : '' }}">{{ __('All') }} <b>{{ num($counts->sum()) }}</b></a>
            @foreach (\App\Models\JobPost::CATEGORIES as $key => $label)
                <a href="{{ request()->fullUrlWithQuery(['category' => $key, 'page' => null]) }}" class="{{ ($f['category'] ?? null) === $key ? 'active' : '' }}">{{ __($label) }} <b>{{ num($counts[$key] ?? 0) }}</b></a>
            @endforeach
        </nav>

        <div class="jb-layout">
            <details class="jb-filters" data-filter-panel open>
                <summary class="btn btn-outline">{!! icon('filter') !!} {{ __('Filter jobs') }}</summary>
                <form method="GET" class="jb-fform" role="search">
                    @if (! empty($f['category']))<input type="hidden" name="category" value="{{ $f['category'] }}">@endif
                    <div class="jb-fhead"><strong>{{ __('Filter opportunities') }}</strong><button type="button" class="jb-fclose" data-filter-close aria-label="{{ __('Close filters') }}">{!! icon('x') !!}</button></div>
                    <label class="field"><span>{{ __('Keyword or post') }}</span><input type="search" name="q" class="input" value="{{ $f['q'] ?? '' }}" placeholder="{{ __('For example: Senior Staff Nurse') }}" autocomplete="off" data-live></label>
                    <label class="field"><span>{{ __('Organisation') }}</span>
                        <select name="organisation" class="select" data-autosubmit>
                            <option value="">{{ __('Any organisation') }}</option>
                            @foreach ($organisations as $org)<option value="{{ $org }}" @selected(($f['organisation'] ?? '') === $org)>{{ $org }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field"><span>{{ __('Country or location') }}</span><input type="search" name="location" class="input" value="{{ $f['location'] ?? '' }}" placeholder="{{ __('For example: Dhaka, Saudi Arabia') }}" autocomplete="off" data-live></label>
                    <label class="field"><span>{{ __('Qualification') }}</span><input type="search" name="qualification" class="input" value="{{ $f['qualification'] ?? '' }}" placeholder="{{ __('For example: Diploma, BSc, Midwifery') }}" autocomplete="off" data-live></label>
                    <label class="field"><span>{{ __('Experience you have') }}</span>
                        <select name="experience" class="select" data-autosubmit>
                            <option value="">{{ __('Any') }}</option>
                            @foreach (\App\Http\Controllers\Site\JobController::EXPERIENCE as $k => $l)<option value="{{ $k }}" @selected(($f['experience'] ?? null) === (string) $k)>{{ __($l) }}</option>@endforeach
                        </select>
                    </label>
                    <label class="field"><span>{{ __('Deadline') }}</span>
                        <select name="deadline" class="select" data-autosubmit>
                            @foreach (\App\Http\Controllers\Site\JobController::DEADLINES as $k => $l)<option value="{{ $k }}" @selected($deadline === $k)>{{ __($l) }}</option>@endforeach
                        </select>
                    </label>
                    <div class="jb-factions">
                        <button type="submit" class="btn btn-primary btn-block">{{ __('Show jobs') }}</button>
                        <a href="{{ route('jobs.index') }}" class="btn btn-outline btn-block">{{ __('Reset filters') }}</a>
                    </div>
                </form>
            </details>

            <div class="jb-results">
                <div class="jb-bar">
                    <span class="tl-count">{{ __(':count jobs', ['count' => num($jobs->total())]) }}</span>
                    <form method="GET" class="tl-sort">
                        @foreach (request()->except(['sort', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                        <select name="sort" class="select" data-autosubmit aria-label="{{ __('Sort') }}">
                            <option value="deadline">{{ __('Deadline soonest') }}</option>
                            <option value="newest" @selected(($f['sort'] ?? '') === 'newest')>{{ __('Newest first') }}</option>
                        </select>
                    </form>
                </div>
                <div class="jb-loading" aria-hidden="true"><span></span><span></span><span></span></div>
                @forelse ($jobs as $job)
                    @include('site.jobs._card', ['job' => $job])
                @empty
                    <div class="empty">{!! icon('briefcase') !!}<h3>{{ __('No jobs match these filters') }}</h3><p>{{ __('Try fewer filters, or include closed listings to see recent vacancies.') }} <a href="{{ route('jobs.index') }}">{{ __('Reset filters') }}</a></p></div>
                @endforelse
                {{ $jobs->links() }}
                <div class="jb-hire"><span>{!! icon('briefcase') !!} {{ \App\Models\Employer::paidPosting() ? __('Hiring nurses or midwives? Post your job here.') : __('Hiring nurses or midwives? Post your job here for free.') }}</span><span><a href="{{ route('employers.index') }}" class="btn btn-outline btn-sm">{{ __('Employers') }}</a> <a href="{{ route('employer.register') }}" class="btn btn-primary btn-sm">{{ __('Post a job') }}</a></span></div>
                <p class="jb-note">{!! icon('shield-check') !!} {{ __('We check each listing against the employer source before publishing. Always confirm the details on the original circular before you apply.') }}</p>
            </div>
        </div>
    </div>
</section>
@endsection
