@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Which course is right for me?'))
@section('description', __('Answer three quick questions and see the three Smart Vision courses that fit where you are now and what you want next.'))

@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-core.css') }}?v={{ filemtime(public_path('assets/site/mod-core.css')) }}">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['All courses' => route('courses.index'), 'Course finder' => null], 'title' => 'Which course is *right for me*?', 'text' => 'Three quick questions. We match your answers against every course we run.'])

<section class="page-body">
    <div class="container cf-grid">
        <form method="GET" action="{{ route('guide.finder') }}" class="cf-form" aria-label="{{ __('Course finder') }}">
            @foreach ([['stage', 'Where are you now?', \App\Support\CourseFinder::STAGES], ['goal', 'What do you want next?', \App\Support\CourseFinder::GOALS], ['mode', 'How do you want to study?', \App\Support\CourseFinder::MODES]] as [$name, $question, $options])
                <fieldset class="cf-q">
                    <legend><span class="cf-n">{{ num($loop->iteration) }}</span>{{ __($question) }}</legend>
                    <div class="cf-opts">
                        @foreach ($options as $value => $label)
                            <label class="cf-opt">
                                <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked(($answers[$name] ?? ($name === 'mode' ? 'any' : null)) === $value) @if ($name !== 'mode') required @endif>
                                <span>{{ __($label) }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endforeach
            <button type="submit" class="btn btn-primary btn-block">{{ __('Show my courses') }} {!! icon('arrow-right') !!}</button>
        </form>

        <div class="cf-results" id="results">
            @if (! $answered)
                <div class="cf-intro">
                    {!! icon('compass') !!}
                    <h2>{{ __('Not sure where to start?') }}</h2>
                    <p>{{ __('A Diploma 1st year student needs something very different from a nurse preparing for the BNMC licence or a job abroad. Pick your answers and we will suggest three courses, with the reason for each.') }}</p>
                </div>
            @elseif ($results->isEmpty())
                <div class="empty">{!! icon('search') !!}<h3>{{ __('No exact match right now') }}</h3><p>{{ __('Talk to us and we will suggest the right batch.') }} <a href="{{ route('contact') }}">{{ __('Contact the Academy') }}</a></p></div>
            @else
                <h2 class="cf-title">{{ __('Your best matches') }}</h2>
                <ol class="cf-list">
                    @foreach ($results as $row)
                        <li class="cf-item">
                            @include('site.partials.course-card', ['course' => $row['course']])
                            @if ($row['reasons'])<p class="cf-why">{!! icon('check-circle') !!} {{ implode(' · ', $row['reasons']) }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            @endif
            <div class="cf-help">
                <span>{{ __('Still confused? Talk to an adviser.') }}</span>
                @if (setting('whatsapp'))<a href="https://wa.me/{{ preg_replace('/\D/', '', setting('whatsapp')) }}?text={{ rawurlencode(__('I need help choosing a course.')) }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener">{!! icon('whatsapp') !!} WhatsApp</a>@endif
                @if (setting('phone'))<a href="{{ phone_href(setting('phone')) }}" class="btn btn-outline btn-sm">{!! icon('phone') !!} {{ phone_display(setting('phone')) }}</a>@endif
            </div>
        </div>
    </div>
</section>
@endsection
