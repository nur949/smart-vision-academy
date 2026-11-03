@extends('layouts.site')
@section('body_class', 'page-home')

@push('head')
@if ($slides->first()?->image)<link rel="preload" as="image" href="{{ media($slides->first()->image) }}">@endif
@endpush

@php
    $heroTitle = __(setting('hero_title', 'Nursing admission and job preparation, now *everything in one platform*'));
    $phone = setting('phone');
    $nextBatch = $batches->first(fn ($b) => $b->start_date);
    $L = is_bn() ? ['ক', 'খ', 'গ', 'ঘ', 'ঙ', 'চ'] : \App\Models\Question::LETTERS;
    $notesList = [
        __('Every class follows the exam syllabus, chapter by chapter. Nothing extra, nothing missing.'),
        __('After each lecture there is a short quiz. Every question has a written explanation.'),
        __('Every week a full model test, then a merit list, so you always know where you stand.'),
    ];
@endphp

@section('content')
{{-- Hero --}}
<section class="hv">
    {{-- Particle canvas and spotlight are decoration only --}}
    <canvas class="hd-fx" aria-hidden="true"></canvas>
    <div class="hd-spot" aria-hidden="true"></div>
    <div class="container hv-grid">
        <div class="hv-copy">
            <p class="hv-kicker" data-hero-in>{{ __(setting('hero_kicker', 'For nursing, midwifery and health job candidates')) }}</p>
            <h1 data-hero-in>{!! accent($heroTitle) !!}<span class="hd-cur" aria-hidden="true">_</span></h1>
            <p class="hv-lead" data-hero-in>{{ __(setting('hero_text', 'Live classes, lecture sheets, MCQ practice, model tests with leaderboards and printed books, all designed for Bangladeshi nursing and health exams.')) }}</p>
            <div class="th-actions" data-hero-in>
                <a href="{{ route('courses.index') }}" class="tbtn tbtn-red">{{ __('Explore courses') }} {!! icon('arrow-right') !!}</a>
                <a href="{{ route('practice.index') }}" class="tbtn tbtn-ghostdark">{{ __('Free MCQ practice') }}</a>
            </div>
            @if ($phone)<p class="hv-call">{{ __('Questions about admission? Call') }} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>@endif
            @if ($stats->isNotEmpty())
                <ul class="hv-stats" data-hero-in>
                    @foreach ($stats->take(4) as $st)<li><strong data-count="{{ preg_replace('/[^0-9.]/', '', $st->value) }}" data-suffix="{{ preg_replace('/[0-9.,\s]/', '', $st->value) }}">{{ num($st->value) }}</strong><span>{{ __($st->label) }}</span></li>@endforeach
                </ul>
            @endif
        </div>
        {{-- Banner photo is set in admin (Home > Hero photo); the small photo and the floating card are optional --}}
        @php
            $heroPic = setting('hero_image') ?: 'uploads/seed/pexels/about.jpg';
            $heroPic2 = setting('hero_image_2');
        @endphp
        <figure class="hd-banner" data-hero-in>
            <span class="hd-banner-frame"><img src="{{ media($heroPic) }}" alt="{{ __('Smart Vision Academy students') }}" width="560" height="672" fetchpriority="high"></span>
            @if ($heroPic2)
                <span class="hd-banner-inset float-card"><img src="{{ media($heroPic2) }}" alt="" width="240" height="180" loading="lazy"><small>{{ __(setting('hero_photo_caption_2', 'Practical class')) }}</small></span>
            @endif
            @if (setting('hero_chip_title'))
                <span class="hd-chip hd-chip-a float-card">{!! icon('video') !!}<span><strong>{{ __(setting('hero_chip_title')) }}</strong>@if (setting('hero_chip_text'))<small>{{ __(setting('hero_chip_text')) }}</small>@endif</span></span>
            @endif
            <span class="hd-chip hd-chip-b float-card">{!! icon('graduation') !!}<span><strong>{{ __('Exam-ready preparation') }}</strong><small>{{ __('Admission, licensing and jobs') }}</small></span></span>
        </figure>
    </div>
</section>

{{-- Quick access: the main areas with live counts --}}
@php
    $tiles = [
        ['courses.index', 'graduation', __('Coaching'), __(':n courses', ['n' => num($quick['courses'])]), 'red'],
        ['qb.hub', 'book-open', __('Question Bank'), __(':n papers', ['n' => num($quick['papers'])]), 'navy'],
        ['exams.index', 'clipboard-check', __('Model tests'), __(':n tests', ['n' => num($quick['tests'])]), 'green'],
        ['books.index', 'book', __('Publications'), __(':n books', ['n' => num($quick['books'])]), 'orange'],
        ['trainings.index', 'award', __('Professional Training'), __(':n trainings', ['n' => num($quick['trainings'])]), 'purple'],
        ['resources.index', 'file-text', __('Free Resources'), __(':n files', ['n' => num($quick['resources'])]), 'teal'],
    ];
@endphp
<section class="hq">
    <div class="container">
        <nav class="hq-grid" data-reveal-stagger aria-label="{{ __('Quick access') }}">
            @foreach ($tiles as [$route, $ic, $label, $count, $tone])
                <a href="{{ route($route) }}" class="hq-tile tone-{{ $tone }}"><span class="hq-ic">{!! icon($ic) !!}</span><span class="hq-tx"><strong>{{ $label }}</strong><small>{{ $count }}</small></span>{!! icon('arrow-right', 'icon hq-go') !!}</a>
            @endforeach
        </nav>
    </div>
</section>

{{-- Offers: Bangla slide cards --}}
@if ($slides->isNotEmpty())
<section class="hv-offers">
    <div class="container">
    @if ($slides->isNotEmpty())
        <div class="hb" data-slider data-auto="6500" aria-roledescription="carousel" aria-label="{{ __('Offers and announcements') }}">
            <div class="hb-track">
                @foreach ($slides as $i => $s)
                    @php
                        $c = $s->course;
                        $url = $s->button_url ?: ($c ? route('courses.show', $c->slug) : route('courses.index'));
                        $meta = $c ? array_filter([
                            $c->class_count ? __(':n classes', ['n' => num($c->class_count)]) : null,
                            $c->exam_count ? __(':n exams', ['n' => num($c->exam_count)]) : null,
                            $c->duration ? local_duration($c->duration) : null,
                        ]) : [];
                    @endphp
                    @if (($s->layout ?? 'image') === 'card')
                        <a href="{{ $url }}" class="hb-card {{ $i === 0 ? 'is-active' : '' }}" data-slide aria-hidden="{{ $i === 0 ? 'false' : 'true' }}" style="--c: {{ $s->color ?: '#C62F33' }}">
                            <span class="hb-text">
                                @if ($s->tag)<span class="hb-tag">{{ __($s->tag) }}</span>@endif
                                <strong class="hb-title">{{ __($s->title) }}</strong>
                                @if ($s->subtitle)<span class="hb-sub">{{ __($s->subtitle) }}</span>@endif
                                @if ($meta)<span class="hb-meta">{{ implode(' · ', $meta) }}</span>@endif
                                <span class="hb-foot">
                                    @if ($c)
                                        <span class="hb-price">@if ($c->isFree()){{ __('Free') }}@else{{ money($c->price()) }}@if ($c->hasDiscount())<del>{{ money($c->fee) }}</del>@endif @endif</span>
                                    @endif
                                    <span class="hb-btn">{{ $s->button_text ? __($s->button_text) : __('See details') }} {!! icon('arrow-right') !!}</span>
                                </span>
                            </span>
                            @if ($s->image)<span class="hb-photo"><img src="{{ media($s->image) }}" alt="" width="640" height="640" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif></span>@endif
                        </a>
                    @else
                        <a href="{{ $url }}" class="hb-card hb-image {{ $i === 0 ? 'is-active' : '' }}" data-slide aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                            @if ($s->image)<img src="{{ media($s->image) }}" alt="{{ $s->title }}" width="1200" height="750" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>@endif
                        </a>
                    @endif
                @endforeach
            </div>
            @if ($slides->count() > 1)
                <div class="hb-nav">
                    <button type="button" data-prev aria-label="{{ __('Previous') }}">{!! icon('chevron-left') !!}</button>
                    <span class="hb-dots">@foreach ($slides as $i => $s)<button type="button" data-dot="{{ $i }}" class="{{ $i === 0 ? 'is-active' : '' }}" aria-label="{{ __('Slide') }} {{ num($i + 1) }}"></button>@endforeach</span>
                    <button type="button" data-next aria-label="{{ __('Next') }}">{!! icon('chevron-right') !!}</button>
                </div>
            @endif
        </div>
    @endif
    </div>
</section>
@endif

@include('site.grow.partials.home-offer')

{{-- Latest notices, one line each --}}
@if ($ticker->isNotEmpty())
    <section class="hm-notice">
        <div class="container hm-notice-in">
            <strong>{{ __('Notice') }}</strong>
            <ul>
                @foreach ($ticker->take(3) as $n)
                    <li><a href="{{ route('notices.show', $n->slug) }}">{{ $n->title }}</a></li>
                @endforeach
            </ul>
            <a href="{{ route('notices.index') }}" class="hm-more">{{ __('All notices') }}</a>
        </div>
    </section>
@endif

{{-- GK Affairs: the Academy's daily general knowledge and current affairs feed --}}
@if ($gkAffairs->isNotEmpty())
    <section class="tsec">
        <div class="container">
            <div class="hm-head" data-reveal><h2>{{ __('GK Affairs') }}<span class="hd-cur" aria-hidden="true">_</span></h2><a href="{{ route('gk.index') }}">{{ __('All GK Affairs') }}</a></div>
            <div class="gk-home" data-reveal>
                @foreach ($gkAffairs as $it)
                    <a href="{{ $it->url() }}" class="gk-home-item">
                        <span class="gk-date"><b>{{ local_date($it->affair_date, 'd') }}</b><small>{{ local_date($it->affair_date, 'M') }}</small></span>
                        <span class="gk-main">@if ($it->categoryLabel())<span class="gk-meta"><span class="tg">{{ __($it->categoryLabel()) }}</span></span>@endif<strong>{{ $it->title }}</strong>@if ($it->excerpt)<span class="ex">{{ \Illuminate\Support\Str::limit($it->excerpt, 110) }}</span>@endif</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Courses by category: tabs switch the carousel in place (Alpine "tabs") --}}
@if ((section_on('home_courses_show') || section_on('home_categories_show')) && $courses->isNotEmpty())
    @php
        $liveCats = $groups->filter(fn ($g) => $g->homeCourses->isNotEmpty())->values();
        $soonCats = $groups->filter(fn ($g) => $g->homeCourses->isEmpty());
    @endphp
    <section class="tsec tsec-tint-blue">
        <div class="container" x-data="tabs" data-default="all">
            <div class="hm-head" data-reveal><h2>{{ __('What are you preparing for?') }}<span class="hd-cur" aria-hidden="true">_</span></h2><span class="hm-head-links">@if (Route::has('guide.finder'))<a href="{{ route('guide.finder') }}">{!! icon('compass') !!} {{ __('Which course is right for me?') }}</a>@endif<a href="{{ route('courses.index') }}">{{ __('All courses') }}</a></span></div>
            <div class="ct-tabs" data-reveal role="tablist" aria-label="{{ __('Course categories') }}" @click="pick" @keydown="onKey">
                <button type="button" role="tab" data-tab="all" class="is-active" aria-selected="true">{!! icon('trophy') !!} {{ __('Popular') }}</button>
                @foreach ($liveCats as $g)
                    <button type="button" role="tab" data-tab="c{{ $g->id }}" aria-selected="false" tabindex="-1">{!! icon($g->icon ?: 'graduation') !!} {{ $g->label() }} <small>{{ num($g->homeCourses->count()) }}</small></button>
                @endforeach
            </div>
            <div data-panel="all" role="tabpanel">
                @include('site.partials.carousel', ['items' => $courses, 'type' => 'course'])
            </div>
            @foreach ($liveCats as $g)
                <div data-panel="c{{ $g->id }}" role="tabpanel" hidden>
                    @include('site.partials.carousel', ['items' => $g->homeCourses, 'type' => 'course'])
                    <p class="ct-more"><a href="{{ route('courses.index', ['category' => $g->slug]) }}">{{ __('All :name courses', ['name' => $g->label()]) }} {!! icon('arrow-right') !!}</a></p>
                </div>
            @endforeach
            @if ($soonCats->isNotEmpty())
                <p class="hc-soon"><b>{{ __('Coming soon') }}:</b> {{ $soonCats->map->label()->implode(', ') }}</p>
            @endif
        </div>
    </section>
@endif

{{-- What is coming up: real batches and tests --}}
@if ($batches->isNotEmpty() || $tests->isNotEmpty())
    <section class="tsec">
        <div class="container hm-two">
            @if ($batches->isNotEmpty())
                <div>
                    <h2 class="hm-h2">{{ __('Admission open') }}<span class="hd-cur" aria-hidden="true">_</span></h2>
                    <ul class="hm-rows" data-reveal-stagger>
                        @foreach ($batches as $b)
                            <li>
                                <span class="d">@if ($b->start_date)<b>{{ local_date($b->start_date, 'd') }}</b>{{ local_date($b->start_date, 'M') }}@else<b>-</b>@endif</span>
                                <a href="{{ route('courses.show', $b->course->slug) }}"><strong>{{ $b->course->label() }}</strong><small>{{ $b->name }}@if ($b->schedule) · {{ $b->schedule }}@endif</small></a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($tests->isNotEmpty())
                <div>
                    <h2 class="hm-h2">{{ __('Free model tests') }}<span class="hd-cur" aria-hidden="true">_</span></h2>
                    <ul class="hm-rows" data-reveal-stagger>
                        @foreach ($tests->take(4) as $x)
                            <li>
                                <span class="d"><b>{{ num($x->questions_count) }}</b>{{ __('Qs') }}</span>
                                <a href="{{ route('exams.show', $x->slug) }}"><strong>{{ $x->title }}</strong><small>{{ __(':n min', ['n' => num($x->duration_minutes)]) }}@if ((float) $x->negative_mark > 0) · {{ __('Negative -:n', ['n' => num((float) $x->negative_mark)]) }}@endif</small></a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('exams.index') }}" class="hm-more">{{ __('All model tests') }}</a>
                </div>
            @endif
        </div>
    </section>
@endif

{{-- Free demo class: the admin's video, else the first course with a sample class --}}
@php
    $demoVideo = setting('home_demo_video') ?: cache()->remember('home_demo_video', 600, fn () => \App\Models\Course::active()->whereNotNull('intro_video')->where('intro_video', '!=', '')->orderByDesc('is_featured')->value('intro_video')
        ?: \App\Models\Lesson::active()->where('is_preview', true)->whereNotNull('video_url')->whereHas('module.course', fn ($c) => $c->active())->value('video_url'));
@endphp
@if ($demoVideo && video_embed($demoVideo))
    <section class="tsec">
        <div class="container hm-demo">
            <div class="hm-demo-copy" data-reveal>
                <h2 class="hm-h2">{{ __(setting('home_demo_title', 'Watch a free demo class')) }}<span class="hd-cur" aria-hidden="true">_</span></h2>
                <p>{{ __(setting('home_demo_text', 'See how our teachers explain a topic before you enroll. Real class, real teacher, no sign-up needed.')) }}</p>
                <div class="hm-demo-actions">
                    <a href="{{ route('courses.index') }}" class="tbtn tbtn-purple">{{ __('See all courses') }}</a>
                    @if (Route::has('guide.schedule'))<a href="{{ route('guide.schedule') }}" class="hm-demo-link">{!! icon('calendar') !!} {{ __('Live class schedule') }}</a>@endif
                </div>
            </div>
            <div data-reveal>@include('site.partials.lite-video', ['url' => $demoVideo, 'title' => __(setting('home_demo_title', 'Watch a free demo class'))])</div>
        </div>
    </section>
@endif

{{-- Today's question (changes daily); the older single sample question is the fallback --}}
@php $hasDailyQuestion = \App\Services\DailyQuestion::enabled() && \App\Services\DailyQuestion::today(); @endphp
@if ($hasDailyQuestion)
    @include('site.engage.partials.daily-question')
@endif

{{-- Latest verified job openings --}}
@php $homeJobs = \App\Models\JobPost::open()->orderByDesc('is_featured')->orderByRaw('deadline_date IS NULL')->orderBy('deadline_date')->limit(3)->get(); @endphp
@if ($homeJobs->isNotEmpty())
    <section class="tsec">
        <div class="container">
            @include('site.jobs._assets')
            <div class="hm-head" data-reveal><h2>{{ __('Latest job openings') }}<span class="hd-cur" aria-hidden="true">_</span></h2><a href="{{ route('jobs.index') }}">{{ __('All jobs') }}</a></div>
            @foreach ($homeJobs as $job)@include('site.jobs._card', ['job' => $job, 'savedIds' => []])@endforeach
        </div>
    </section>
@endif

{{-- Free scholarship test --}}
<div class="container hm-promo-wrap">@include('site.grow.partials.scholarship-promo')</div>

{{-- Try one question --}}
@if ($sampleQ && ! $hasDailyQuestion)
    <section class="tsec tsec-tint-lav">
        <div class="container hm-try">
            <div class="hm-try-copy" data-reveal>
                <h2 class="hm-h2">{{ __('Try one question') }}<span class="hd-cur" aria-hidden="true">_</span></h2>
                <p>{{ __('This is how practice works here. Pick an answer and you see the right one with a short explanation. Build a set of your own with the subjects, number of questions and time you want.') }}</p>
                <a href="{{ route('practice.index') }}" class="tbtn tbtn-purple">{{ __('Build a practice set') }}</a>
            </div>
            <div class="hm-q" data-reveal data-sample data-correct="{{ (int) $sampleQ->correct_option }}">
                <small>{{ $sampleQ->subject?->label() }}@if ($sampleQ->topic) · {{ $sampleQ->topic }}@endif</small>
                <p class="q">{{ $sampleQ->question }}</p>
                <div class="opts">
                    @foreach ($sampleQ->options ?? [] as $oi => $opt)
                        <button type="button" data-opt="{{ $oi }}"><span>{{ $L[$oi] ?? $oi + 1 }}</span>{{ $opt }}</button>
                    @endforeach
                </div>
                <p class="ex" data-ex hidden>{{ $sampleQ->explanation }}</p>
            </div>
        </div>
    </section>
@endif

{{-- A note from the team --}}
<section class="tsec tsec-tint-cream">
    <div class="container hm-note">
        <div>
            <h2 class="hm-h2">{{ __(setting('home_note_title', 'How we teach')) }}<span class="hd-cur" aria-hidden="true">_</span></h2>
            <p>{{ __(setting('home_note_text', 'Most of our students study while working a shift or living far from Dhaka. So we keep classes short, put every class online the same night, and make sure a student who misses a week can still catch up from the recordings and lecture sheets.')) }}</p>
            <p class="sign">{{ __('Smart Vision Academy team') }}</p>
        </div>
        <ol>
            @foreach ($notesList as $t)<li>{{ $t }}</li>@endforeach
        </ol>
    </div>
</section>

{{-- Books --}}
@if (section_on('home_books_show') && $books->isNotEmpty())
    <section class="tsec tsec-tint-peach">
        <div class="container">
            <div class="bk-panel" data-reveal>
                <div class="hm-head" data-reveal><h2>{{ __('Books from our shop') }}<span class="hd-cur" aria-hidden="true">_</span></h2><a href="{{ route('books.index') }}" class="bk-all">{{ __('See all') }}</a></div>
                @include('site.partials.carousel', ['items' => $books, 'type' => 'book'])
            </div>
        </div>
    </section>
@endif

{{-- Students in their own words --}}
@if (section_on('home_stories_show') && $stories->isNotEmpty())
    <section class="tsec">
        <div class="container">
            <div class="hm-head" data-reveal><h2>{{ __('From our students') }}<span class="hd-cur" aria-hidden="true">_</span></h2></div>
            <div class="ml-carousel hm-quotes-car" data-carousel>
                <button type="button" class="ml-arrow prev" data-prev aria-label="{{ __('Previous') }}">{!! icon('chevron-left') !!}</button>
                <div class="ml-track hm-quotes" data-track>
                    @foreach ($stories as $s)
                        <figure class="ml-item">
                            <blockquote>{{ $s->quote }}</blockquote>
                            <figcaption>
                                @if ($s->photo)<img src="{{ media($s->photo) }}" alt="" loading="lazy" width="40" height="40">@else<span class="av">{{ initials($s->name) }}</span>@endif
                                <span><strong>{{ $s->name }}</strong>{{ $s->achievement ?: $s->role }}</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
                <button type="button" class="ml-arrow next" data-next aria-label="{{ __('Next') }}">{!! icon('chevron-right') !!}</button>
            </div>
            @if (Route::has('stories.index'))
                <div class="hm-more-links">
                    <a href="{{ route('stories.index') }}" class="tbtn tbtn-ghostdark">{{ __('See all success stories') }} {!! icon('arrow-right') !!}</a>
                    @if (Route::has('stories.share'))<a href="{{ route('stories.share') }}" class="hm-demo-link">{!! icon('star') !!} {{ __('Passed with us? Share your result') }}</a>@endif
                </div>
            @endif
        </div>
    </section>
@endif

@include('site.content.partials.google-reviews')
@include('site.content.partials.youtube-latest')

{{-- Free PDF for a phone number --}}
@if (\App\Models\LeadMagnet::active()->whereNotNull('file')->exists())
    <section class="tsec"><div class="container">@include('site.grow.partials.lead-magnet')</div></section>
@endif

{{-- Teachers --}}
@if (section_on('home_faculty_show') && $faculty->isNotEmpty())
    <section class="tsec tsec-tint-mint">
        <div class="container">
            <div class="hm-head" data-reveal><h2>{{ __('Our teachers') }}<span class="hd-cur" aria-hidden="true">_</span></h2><a href="{{ Route::has('teachers.index') ? route('teachers.index') : route('about') }}">{{ Route::has('teachers.index') ? __('All teachers') : __('About us') }}</a></div>
            <div class="hm-teachers" data-reveal-stagger>
                @foreach ($faculty as $f)
                    @php $profileUrl = Route::has('teachers.show') ? $f->url() : null; @endphp
                    <{{ $profileUrl ? 'a' : 'div' }} @if ($profileUrl) href="{{ $profileUrl }}" class="hm-teacher-link" @endif>
                        @if ($f->photo)<img src="{{ media($f->photo) }}" alt="{{ $f->name }}" loading="lazy" width="72" height="72">@else<span class="av">{{ initials($f->name) }}</span>@endif
                        <span><strong>{{ $f->name }}</strong><em>{{ $f->designation }}</em>@if ($f->qualification)<small>{{ $f->qualification }}</small>@endif</span>
                    </{{ $profileUrl ? 'a' : 'div' }}>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- App, said plainly --}}
@if (section_on('home_app_show') && setting('app_android_url'))
    <section class="hm-app">
        <div class="container hm-app-in">
            <p><strong>{{ __('Mobile app') }}</strong> {{ setting('app_android_url') ? __('Classes, practice and results on your phone.') : __('We are building the Android app. Until then the website works fully on your phone.') }}</p>
            @if (setting('app_android_url'))<a href="{{ setting('app_android_url') }}" target="_blank" rel="noopener" class="tbtn tbtn-ghostdark">Google Play</a>@endif
        </div>
    </section>
@endif
@endsection

@push('scripts')
<script src="{{ asset('assets/site/hero-fx.js') }}?v={{ filemtime(public_path('assets/site/hero-fx.js')) }}" nonce="{{ $cspNonce ?? '' }}" defer></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var box = document.querySelector('[data-sample]');
    if (!box) return;
    var right = parseInt(box.dataset.correct, 10);
    box.querySelectorAll('[data-opt]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (box.classList.contains('done')) return;
            box.classList.add('done');
            var pick = parseInt(b.dataset.opt, 10);
            box.querySelectorAll('[data-opt]').forEach(function (o) {
                var v = parseInt(o.dataset.opt, 10);
                if (v === right) o.classList.add('right');
                else if (v === pick) o.classList.add('wrong');
                o.disabled = true;
            });
            box.querySelector('[data-ex]').hidden = false;
        });
    });
})();
</script>
@endpush
