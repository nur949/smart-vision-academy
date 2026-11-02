@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Success stories'))
@section('description', __('Written stories, video reviews and course reviews from Smart Vision Academy students.'))
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success stories' => null], 'title' => 'Success stories', 'text' => 'In their own words: students who prepared with us and passed.'])
<section class="page-body"><div class="container">
@include('site.stories.partials.subnav')

<form method="GET" action="{{ route('stories.index') }}" class="st-filters" x-data="storyFilter">
    <div class="field">
        <label for="sf_course">{{ __('Course') }}</label>
        <select class="select" id="sf_course" name="course" @change="submit">
            <option value="">{{ __('All courses') }}</option>
            @foreach ($courses as $id => $title)<option value="{{ $id }}" @selected($courseId === $id)>{{ $title }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="sf_exam">{{ __('Exam') }}</label>
        <select class="select" id="sf_exam" name="exam" @change="submit">
            <option value="">{{ __('All exams') }}</option>
            @foreach (\App\Models\SuccessEntry::EXAMS as $k => $l)<option value="{{ $k }}" @selected($exam === $k)>{{ __($l) }}</option>@endforeach
        </select>
    </div>
    <div class="field">
        <label for="sf_group">{{ __('Group videos by') }}</label>
        <select class="select" id="sf_group" name="group" @change="submit">
            <option value="exam" @selected($group === 'exam')>{{ __('Exam') }}</option>
            <option value="batch" @selected($group === 'batch')>{{ __('Batch') }}</option>
        </select>
    </div>
    <button class="btn btn-outline st-filter-go">{{ __('Apply') }}</button>
</form>

@if ($testimonials->isNotEmpty())
<section class="st-block" aria-labelledby="st-written">
    <h2 id="st-written">{{ __('Written stories') }}</h2>
    <div class="st-stories">
        @foreach ($testimonials as $t)
            <figure class="st-story">
                <blockquote>{{ $t->quote }}</blockquote>
                <figcaption>
                    @if ($t->photo)<img src="{{ media($t->photo) }}" alt="" loading="lazy" width="56" height="56">@else<span class="st-av" aria-hidden="true">{{ initials($t->name) }}</span>@endif
                    <span><strong>{{ $t->name }}</strong>@if ($t->achievement)<small>{{ $t->achievement }}</small>@elseif ($t->role)<small>{{ $t->role }}</small>@endif</span>
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
@endif

<section class="st-block" aria-labelledby="st-videos">
    <div class="st-block-head">
        <h2 id="st-videos">{{ __('Video reviews') }}</h2>
        @auth<a href="{{ route('stories.video') }}" class="btn btn-sm btn-outline">{!! icon('video') !!} {{ __('Share a video') }}</a>@endauth
    </div>
    @forelse ($videoGroups as $label => $items)
        <h3 class="st-group">{{ $label }} <small>{{ num($items->count()) }}</small></h3>
        <div class="st-videos">@foreach ($items as $v)@include('site.stories.partials.video-card', ['v' => $v])@endforeach</div>
    @empty
        <div class="empty st-empty">
            {!! icon('video') !!}
            <h3>{{ __('No video reviews yet') }}</h3>
            <p>{{ __('Finished a course with us? Record 30 to 60 seconds on your phone about how you prepared. Your video helps the next batch.') }}</p>
            <a href="{{ route('stories.video') }}" class="btn btn-primary">{{ __('Share a video review') }}</a>
        </div>
    @endforelse
</section>

<section class="st-block" aria-labelledby="st-reviews">
    <h2 id="st-reviews">{{ __('Course reviews') }}</h2>
    @if ($reviews->isNotEmpty())
        <div class="st-reviews">
            @foreach ($reviews as $r)
                <article class="st-review">
                    <header>
                        <strong>{{ $r->displayName() }}</strong>
                        @if ($r->is_verified)<span class="st-verified">{!! icon('check-circle') !!} {{ __('Verified student') }}</span>@endif
                    </header>
                    <span class="stars" role="img" aria-label="{{ __(':n out of 5', ['n' => num($r->rating)]) }}">@for ($k = 1; $k <= 5; $k++){!! icon('star', 'icon '.($k <= $r->rating ? 'on' : '')) !!}@endfor</span>
                    <p>{{ $r->body }}</p>
                    <footer>@if ($r->course)<a href="{{ route('courses.show', $r->course->slug) }}#reviews">{{ $r->course->title }}</a> · @endif{{ local_date($r->created_at) }}</footer>
                </article>
            @endforeach
        </div>
        {{ $reviews->links() }}
    @else
        <div class="empty st-empty">{!! icon('star') !!}<h3>{{ __('No course reviews yet') }}</h3><p>{{ __('Enrolled students can review a course from its page.') }}</p></div>
    @endif
</section>
</div></section>
@endsection
