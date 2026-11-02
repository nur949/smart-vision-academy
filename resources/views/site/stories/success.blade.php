@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Success gallery'))
@section('description', __('Smart Vision Academy students who passed BNMC licensing, nursing admission and Senior Staff Nurse recruitment exams.'))
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success stories' => route('stories.index'), 'Success gallery' => null], 'title' => 'Success gallery', 'text' => 'Students who passed their licensing, admission and recruitment exams after preparing with us.'])
<section class="page-body"><div class="container">
@include('site.stories.partials.subnav')

<form method="GET" action="{{ route('stories.success') }}" class="st-filters" x-data="storyFilter">
    <div class="field">
        <label for="sg_year">{{ __('Year') }}</label>
        <select class="select" id="sg_year" name="year" @change="submit">
            <option value="">{{ __('All years') }}</option>
            @foreach ($years as $y)<option value="{{ $y }}" @selected($year === $y)>{{ num($y) }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="sg_exam">{{ __('Exam') }}</label>
        <select class="select" id="sg_exam" name="exam" @change="submit">
            <option value="">{{ __('All exams') }}</option>
            @foreach (\App\Models\SuccessEntry::EXAMS as $k => $l)<option value="{{ $k }}" @selected($exam === $k)>{{ __($l) }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="sg_course">{{ __('Course') }}</label>
        <select class="select" id="sg_course" name="course" @change="submit">
            <option value="">{{ __('All courses') }}</option>
            @foreach ($courses as $id => $title)<option value="{{ $id }}" @selected($courseId === $id)>{{ $title }}</option>@endforeach
        </select>
    </div>
    <button class="btn btn-outline st-filter-go">{{ __('Apply') }}</button>
    @if ($filtered)<a href="{{ route('stories.success') }}" class="st-clear">{{ __('Clear filters') }}</a>@endif
</form>

@if ($entries->isNotEmpty())
    <p class="st-count">{{ __(':count students', ['count' => num($entries->total())]) }}</p>
    <div class="st-grid">@foreach ($entries as $e)@include('site.stories.partials.entry-card', ['e' => $e])@endforeach</div>
    {{ $entries->links() }}
@else
    <div class="empty st-empty">
        {!! icon('trophy') !!}
        <h3>{{ $filtered ? __('No results match these filters') : __('The gallery opens with your result') }}</h3>
        <p>{{ $filtered ? __('Try another year or exam.') : __('Passed your exam after studying with us? Add your result and photo. The Academy checks every entry before it goes up.') }}</p>
        @unless ($filtered)<a href="{{ route('stories.share') }}" class="btn btn-primary">{{ __('Share your result') }}</a>@endunless
    </div>
@endif

@if ($whereNow->isNotEmpty() || $alumniUrl)
<section class="st-block st-now-block" aria-labelledby="st-now">
    <div class="st-block-head">
        <h2 id="st-now">{{ __('Where are they now') }}</h2>
        @if ($alumniUrl)<a href="{{ $alumniUrl }}" class="btn btn-sm btn-outline">{{ __('Alumni directory') }} {!! icon('arrow-right') !!}</a>@endif
    </div>
    @if ($whereNow->isNotEmpty())
        <ul class="st-now-list">
            @foreach ($whereNow as $n)
                <li>
                    <strong>{{ $n->displayName() }}</strong>
                    <span>{{ collect([$n->current_position, $n->current_institution])->filter()->implode(', ') }}</span>
                    @if ($n->country)<small>{!! icon('map-pin') !!} {{ $n->country }}</small>@endif
                </li>
            @endforeach
        </ul>
    @endif
</section>
@endif

<aside class="st-cta">
    <div>
        <h2>{{ __('Passed your exam?') }}</h2>
        <p>{{ __('Add your result to the gallery. You choose how your name appears.') }}</p>
    </div>
    <a href="{{ route('stories.share') }}" class="btn btn-primary">{!! icon('trophy') !!} {{ __('Share your result') }}</a>
</aside>
</div></section>
@endsection
