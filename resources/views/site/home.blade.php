@extends('layouts.site')
@section('body_class', 'page-home')

@push('head')
@if ($slides->first()?->image)<link rel="preload" as="image" href="{{ media($slides->first()->image) }}">@endif
@endpush

@php
    $heroTitle = __(setting('hero_title', 'Nursing admission and job preparation, now *everything in one platform*'));
    $phone = setting('phone');
    $nextBatch = $batches->first(fn ($b) => $b->start_date);
    $heroPoints = $batches->pluck('course')->filter()->merge($courses)->unique('id')->take(4)->values();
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
    <div class="container hv-grid">
        <div class="hv-copy">
            <p class="hv-kicker">{{ __(setting('hero_kicker', 'For nursing, midwifery and health job candidates')) }}</p>
            <h1>{!! accent($heroTitle) !!}</h1>
            @if ($heroPoints->isNotEmpty())
                <ul class="hv-list">
                    @foreach ($heroPoints as $p)
                        <li><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.6l2.7 6 6.5.6-4.9 4.3 1.4 6.4L12 16.6l-5.7 3.3 1.4-6.4-4.9-4.3 6.5-.6z"/></svg><a href="{{ route('courses.show', $p->slug) }}">{{ $p->title }}</a></li>
                    @endforeach
                </ul>
            @else
                <p class="hv-lead">{{ __(setting('hero_text', 'Live classes, lecture sheets, MCQ practice, model tests with leaderboards and printed books, all designed for Bangladeshi nursing and health exams.')) }}</p>
            @endif
            <div class="th-actions">
                <a href="{{ route('courses.index') }}" class="tbtn tbtn-red">{{ __('Explore courses') }} {!! icon('arrow-right') !!}</a>
                <a href="{{ route('practice.index') }}" class="tbtn tbtn-ghostdark">{{ __('Free MCQ practice') }}</a>
            </div>
            @if ($phone)<p class="hv-call">{{ __('Questions about admission? Call') }} <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a></p>@endif
        </div>
        <div class="hv-media">@include('site.partials.hero-art')</div>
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

{{-- Categories: real course pictures; empty categories in one plain line --}}
@if (section_on('home_categories_show') && $groups->isNotEmpty())
    @php
        $liveCats = $groups->filter(fn ($g) => $g->homeCourses->isNotEmpty());
        $soonCats = $groups->filter(fn ($g) => $g->homeCourses->isEmpty());
    @endphp
    <section class="tsec">
        <div class="container">
            <div class="hm-head"><h2>{{ __('What are you preparing for?') }}</h2><a href="{{ route('courses.index') }}">{{ __('All courses') }}</a></div>
            <div class="hc-grid">
                @foreach ($liveCats as $g)
                    @php $pic = $g->homeCourses->first(fn ($c) => $c->thumbnail)?->thumbnail; $n = $g->homeCourses->count(); @endphp
                    <a href="{{ route('courses.index', ['category' => $g->slug]) }}" class="hc">
                        <span class="hc-pic">@if ($pic)<img src="{{ media($pic) }}" alt="" loading="lazy" width="400" height="250">@endif</span>
                        <span class="hc-txt"><strong>{{ $g->label() }}</strong><small>{{ __(':count courses', ['count' => num($n)]) }}</small></span>
                    </a>
                @endforeach
            </div>
            @if ($soonCats->isNotEmpty())
                <p class="hc-soon"><b>{{ __('Coming soon') }}:</b> {{ $soonCats->map->label()->implode(', ') }}</p>
            @endif
        </div>
    </section>
@endif

{{-- Courses --}}
@if (section_on('home_courses_show') && $courses->isNotEmpty())
    <section class="tsec tsec-tint-blue">
        <div class="container">
            <div class="hm-head"><h2>{{ __('Popular courses') }}</h2><a href="{{ route('courses.index') }}">{{ __('View all') }}</a></div>
            @include('site.partials.carousel', ['items' => $courses, 'type' => 'course'])
        </div>
    </section>
@endif

{{-- What is coming up: real batches and tests --}}
@if ($batches->isNotEmpty() || $tests->isNotEmpty())
    <section class="tsec">
        <div class="container hm-two">
            @if ($batches->isNotEmpty())
                <div>
                    <h2 class="hm-h2">{{ __('Admission open') }}</h2>
                    <ul class="hm-rows">
                        @foreach ($batches as $b)
                            <li>
                                <span class="d">@if ($b->start_date)<b>{{ local_date($b->start_date, 'd') }}</b>{{ local_date($b->start_date, 'M') }}@else<b>-</b>@endif</span>
                                <a href="{{ route('courses.show', $b->course->slug) }}"><strong>{{ $b->course->title }}</strong><small>{{ $b->name }}@if ($b->schedule) · {{ $b->schedule }}@endif</small></a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if ($tests->isNotEmpty())
                <div>
                    <h2 class="hm-h2">{{ __('Free model tests') }}</h2>
                    <ul class="hm-rows">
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

{{-- Try one question --}}
@if ($sampleQ)
    <section class="tsec tsec-tint-lav">
        <div class="container hm-try">
            <div class="hm-try-copy">
                <h2 class="hm-h2">{{ __('Try one question') }}</h2>
                <p>{{ __('This is how practice works here. Pick an answer and you see the right one with a short explanation. Build a set of your own with the subjects, number of questions and time you want.') }}</p>
                <a href="{{ route('practice.index') }}" class="tbtn tbtn-purple">{{ __('Build a practice set') }}</a>
            </div>
            <div class="hm-q" data-sample data-correct="{{ (int) $sampleQ->correct_option }}">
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
            <h2 class="hm-h2">{{ __(setting('home_note_title', 'How we teach')) }}</h2>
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
            <div class="bk-panel">
                <div class="hm-head"><h2>{{ __('Books from our shop') }}</h2><a href="{{ route('books.index') }}" class="bk-all">{{ __('See all') }}</a></div>
                @include('site.partials.carousel', ['items' => $books, 'type' => 'book'])
            </div>
        </div>
    </section>
@endif

{{-- Students in their own words --}}
@if (section_on('home_stories_show') && $stories->isNotEmpty())
    <section class="tsec">
        <div class="container">
            <div class="hm-head"><h2>{{ __('From our students') }}</h2></div>
            <div class="hm-quotes">
                @foreach ($stories->take(6) as $s)
                    <figure>
                        <blockquote>{{ $s->quote }}</blockquote>
                        <figcaption>
                            @if ($s->photo)<img src="{{ media($s->photo) }}" alt="" loading="lazy" width="40" height="40">@else<span class="av">{{ initials($s->name) }}</span>@endif
                            <span><strong>{{ $s->name }}</strong>{{ $s->achievement ?: $s->role }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Teachers --}}
@if (section_on('home_faculty_show') && $faculty->isNotEmpty())
    <section class="tsec tsec-tint-mint">
        <div class="container">
            <div class="hm-head"><h2>{{ __('Our teachers') }}</h2><a href="{{ route('about') }}">{{ __('About us') }}</a></div>
            <div class="hm-teachers">
                @foreach ($faculty as $f)
                    <div>
                        @if ($f->photo)<img src="{{ media($f->photo) }}" alt="{{ $f->name }}" loading="lazy" width="72" height="72">@else<span class="av">{{ initials($f->name) }}</span>@endif
                        <span><strong>{{ $f->name }}</strong><em>{{ $f->designation }}</em>@if ($f->qualification)<small>{{ $f->qualification }}</small>@endif</span>
                    </div>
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
