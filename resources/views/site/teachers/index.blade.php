@extends('layouts.site')
@section('body_class', 'pg-info pg-teachers')
@section('title', __('Our teachers'))
@section('description', __('Meet the nurses, midwives and subject teachers who teach at :site: their background, subjects and courses.', ['site' => setting('site_name', 'Smart Vision Academy')]))
@pushOnce('head', 'mod-teachers-css')
<link rel="stylesheet" href="{{ asset('assets/site/mod-teachers.css') }}?v={{ filemtime(public_path('assets/site/mod-teachers.css')) }}">
@endPushOnce
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Our teachers' => null], 'title' => 'Our teachers', 'text' => 'Every class is taught by people who have worked on the wards and sat the same exams you are preparing for.'])
<section class="page-body"><div class="container">

@if ($teachers->isEmpty())
    <div class="tch-empty">{!! icon('users') !!}<p>{{ __('Teacher profiles will appear here soon.') }}</p></div>
@else
    <form method="GET" action="{{ route('teachers.index') }}" class="tch-bar" role="search">
        <label class="tch-search">
            {!! icon('search') !!}
            <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search by name or subject') }}" aria-label="{{ __('Search by name or subject') }}">
        </label>
        @if ($subject !== '')<input type="hidden" name="subject" value="{{ $subject }}">@endif
        <button class="tbtn tbtn-green">{{ __('Search') }}</button>
    </form>

    @if ($subjects->isNotEmpty())
        <nav class="chips tch-chips" aria-label="{{ __('Filter by subject') }}">
            <a href="{{ route('teachers.index', array_filter(['q' => $q])) }}" class="chip {{ $subject === '' ? 'active' : '' }}">{{ __('All subjects') }}</a>
            @foreach ($subjects as $s)
                <a href="{{ route('teachers.index', array_filter(['subject' => $s, 'q' => $q])) }}" class="chip {{ $subject === $s ? 'active' : '' }}">{{ $s }}</a>
            @endforeach
        </nav>
    @endif

    <p class="tch-count">{{ __(':n teachers', ['n' => num($shown->count())]) }}</p>

    @if ($shown->isEmpty())
        <div class="tch-empty">{!! icon('search') !!}<p>{{ __('No teacher matches this search.') }}</p><a href="{{ route('teachers.index') }}" class="tbtn tbtn-ghost">{{ __('Show all teachers') }}</a></div>
    @else
        <div class="tch-grid">
            @foreach ($shown as $t)
                <a href="{{ $t->url() }}" class="tch-card">
                    <span class="tch-photo">@if ($t->photo)<img src="{{ media($t->photo) }}" alt="{{ $t->name }}" loading="lazy" width="320" height="400">@else<span class="tch-initials">{{ initials($t->name) }}</span>@endif</span>
                    <span class="tch-body">
                        <strong>{{ $t->name }}</strong>
                        @if ($t->designation)<span class="tch-role">{{ $t->designation }}</span>@endif
                        @if ($t->qualification)<small class="tch-qual">{{ $t->qualification }}</small>@endif
                        @if ($t->subjectList())<span class="tch-tags">@foreach (array_slice($t->subjectList(), 0, 3) as $s)<em>{{ $s }}</em>@endforeach</span>@endif
                        <span class="tch-meta">
                            @if ($t->experience_years)<span>{!! icon('briefcase') !!} {{ __(':n years', ['n' => num($t->experience_years)]) }}</span>@endif
                            @if (! empty($courseCounts[$t->user_id]))<span>{!! icon('book-open') !!} {{ __(':n courses', ['n' => num($courseCounts[$t->user_id])]) }}</span>@endif
                        </span>
                        <span class="tch-more">{{ __('View profile') }} {!! icon('arrow-right') !!}</span>
                    </span>
                </a>
            @endforeach
        </div>
    @endif
@endif

</div></section>
@endsection
