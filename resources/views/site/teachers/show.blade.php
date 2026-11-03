@extends('layouts.site')
@section('body_class', 'pg-info pg-teachers')
@section('title', $teacher->name.($teacher->designation ? ' | '.$teacher->designation : ''))
@section('description', \Illuminate\Support\Str::limit(trim(($teacher->bio ?: $teacher->about) ?: __(':name teaches at :site.', ['name' => $teacher->name, 'site' => setting('site_name', 'Smart Vision Academy')])), 160))
@section('og_type', 'profile')
@if ($teacher->photo)@section('og_image', media($teacher->photo))@endif
@pushOnce('head', 'mod-teachers-css')
<link rel="stylesheet" href="{{ asset('assets/site/mod-teachers.css') }}?v={{ filemtime(public_path('assets/site/mod-teachers.css')) }}">
@endPushOnce
@php
    $subjects = $teacher->subjectList();
    $socials = $teacher->socialLinks();
    $paragraphs = array_filter(array_map('trim', preg_split('/\R{2,}/u', (string) $teacher->about)));
    $ld = array_filter([
        '@'.'context' => 'https://schema.org', '@type' => 'Person', 'name' => $teacher->name, 'url' => $teacher->url(),
        'jobTitle' => $teacher->designation, 'description' => $teacher->bio,
        'image' => $teacher->photo ? media($teacher->photo) : null,
        'knowsAbout' => array_values(array_merge($subjects, $teacher->expertise ?? [])) ?: null,
        'worksFor' => ['@type' => 'EducationalOrganization', 'name' => setting('site_name', 'Smart Vision Academy'), 'url' => url('/')],
        'sameAs' => array_values(array_column($socials, 'url')) ?: null,
    ]);
    $crumbsLd = ['@'.'context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('Our teachers'), 'item' => route('teachers.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $teacher->name, 'item' => $teacher->url()],
    ]];
@endphp
@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($crumbsLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="tch-hero">
    <div class="container">
        <nav class="crumbs" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('teachers.index') }}">{{ __('Our teachers') }}</a>{!! icon('chevron-right') !!}<span>{{ $teacher->name }}</span>
        </nav>
        <div class="tch-hero-in">
            <div class="tch-portrait">@if ($teacher->photo)<img src="{{ media($teacher->photo) }}" alt="{{ $teacher->name }}" width="360" height="450">@else<span class="tch-initials">{{ initials($teacher->name) }}</span>@endif</div>
            <div class="tch-intro">
                <h1>{{ $teacher->name }}</h1>
                @if ($teacher->designation)<p class="tch-role">{{ $teacher->designation }}</p>@endif
                @if ($teacher->qualification)<p class="tch-qual">{{ $teacher->qualification }}</p>@endif
                @if ($teacher->bio)<p class="tch-lede">{{ $teacher->bio }}</p>@endif
                @if ($subjects)<div class="tch-tags">@foreach ($subjects as $s)<em>{{ $s }}</em>@endforeach</div>@endif

                @php
                    $facts = array_filter([
                        $teacher->experience_years ? [num($teacher->experience_years), __('Years of experience')] : null,
                        $stats['courses'] ? [num($stats['courses']), __('Courses')] : null,
                        $stats['students'] ? [num($stats['students']), __('Students taught')] : null,
                        $stats['rating'] ? [num($stats['rating']).'/'.num(5), __(':n reviews', ['n' => num($stats['reviews'])])] : null,
                    ]);
                @endphp
                @if ($facts)
                    <dl class="tch-facts">
                        @foreach ($facts as [$value, $label])<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                    </dl>
                @endif

                <div class="tch-actions">
                    @if ($courses->isNotEmpty())<a href="#courses" class="tbtn tbtn-green">{!! icon('book-open') !!} {{ __('See courses') }}</a>@endif
                    @foreach ($socials as $field => $s)
                        <a href="{{ $s['url'] }}" class="tch-social" target="_blank" rel="noopener nofollow" aria-label="{{ $s['label'] }}" title="{{ $s['label'] }}">{!! icon(['facebook_url' => 'facebook', 'linkedin_url' => 'linkedin', 'youtube_url' => 'youtube', 'website_url' => 'globe'][$field]) !!}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="page-body"><div class="container">
    @if ($paragraphs || $teacher->experience || $teacher->education || $teacher->achievements || $teacher->expertise)
    <div class="tch-layout">
        <div class="tch-main">
            @if ($paragraphs)
                <section class="tch-block">
                    <h2>{{ __('About the teacher') }}</h2>
                    <div class="tch-prose">@foreach ($paragraphs as $p)<p>{!! nl2br(e($p)) !!}</p>@endforeach</div>
                </section>
            @endif

            @if ($teacher->experience)
                <section class="tch-block">
                    <h2>{{ __('Experience') }}</h2>
                    <ol class="tch-timeline">@foreach ($teacher->experience as $line)<li>{{ $line }}</li>@endforeach</ol>
                </section>
            @endif

            @if ($teacher->education)
                <section class="tch-block">
                    <h2>{{ __('Education') }}</h2>
                    <ul class="tch-list">@foreach ($teacher->education as $line)<li>{!! icon('graduation') !!}<span>{{ $line }}</span></li>@endforeach</ul>
                </section>
            @endif

            @if ($teacher->achievements)
                <section class="tch-block">
                    <h2>{{ __('Achievements') }}</h2>
                    <ul class="tch-list">@foreach ($teacher->achievements as $line)<li>{!! icon('award') !!}<span>{{ $line }}</span></li>@endforeach</ul>
                </section>
            @endif
        </div>

        @if ($teacher->expertise)
            <aside class="tch-side">
                <h2>{{ __('Teaches best') }}</h2>
                <ul>@foreach ($teacher->expertise as $line)<li>{!! icon('check') !!}<span>{{ $line }}</span></li>@endforeach</ul>
            </aside>
        @endif
    </div>
    @endif

    @if ($courses->isNotEmpty())
        <section class="tch-block tch-wide" id="courses">
            <h2>{{ __('Courses by :name', ['name' => $teacher->name]) }}</h2>
            <div class="course-grid">@foreach ($courses->take(6) as $course)@include('site.partials.course-card', ['course' => $course])@endforeach</div>
            @if ($courses->count() > 6)
                <details class="tch-morecourses">
                    <summary class="tbtn tbtn-ghost">{{ __('Show all :n courses', ['n' => num($courses->count())]) }}</summary>
                    <div class="course-grid">@foreach ($courses->slice(6) as $course)@include('site.partials.course-card', ['course' => $course])@endforeach</div>
                </details>
            @endif
        </section>
    @endif

    @if ($reviews->isNotEmpty())
        <section class="tch-block tch-wide">
            <h2>{{ __('What students say') }}</h2>
            <div class="tch-reviews">
                @foreach ($reviews as $r)
                    <figure>
                        <div class="tch-stars" aria-label="{{ __(':n out of 5', ['n' => num($r->rating)]) }}">@for ($i = 1; $i <= 5; $i++)<span class="{{ $i <= $r->rating ? 'on' : '' }}">{!! icon('star') !!}</span>@endfor</div>
                        <blockquote>{{ \Illuminate\Support\Str::limit($r->body, 260) }}</blockquote>
                        <figcaption><strong>{{ $r->displayName() }}</strong>@if ($r->course)<a href="{{ $r->course->url() }}">{{ $r->course->label() }}</a>@endif</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    @if ($others->isNotEmpty())
        <section class="tch-block tch-wide">
            <div class="tch-head"><h2>{{ __('Other teachers') }}</h2><a href="{{ route('teachers.index') }}">{{ __('All teachers') }} {!! icon('arrow-right') !!}</a></div>
            <div class="tch-others">
                @foreach ($others as $o)
                    <a href="{{ $o->url() }}">
                        <span class="av">@if ($o->photo)<img src="{{ media($o->photo) }}" alt="" loading="lazy" width="56" height="56">@else{{ initials($o->name) }}@endif</span>
                        <span><strong>{{ $o->name }}</strong>@if ($o->designation)<small>{{ $o->designation }}</small>@endif</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div></section>
@endsection
