@extends('layouts.site')
@section('title', $course->meta_title ?: $course->label())
@section('description', $course->meta_description ?: ($course->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($course->description), 160)))
@section('og_image', media($course->thumbnail) ?? '')
@section('body_class', 'has-mobile-cta pg-courses')

@php
    $active = $enrollment && $enrollment->grantsAccess();
    $lessonTotal = $course->modules->sum(fn ($m) => $m->lessons->count());
    $off = $course->hasDiscount() ? round((1 - $course->price() / max(1, $course->fee)) * 100) : 0;
    $features = $course->features ?: array_values(array_filter([
        $course->class_count ? __(':n live classes', ['n' => num($course->class_count)]) : null,
        $course->exam_count ? __(':n exams and quizzes', ['n' => num($course->exam_count)]) : null,
        __('PDF lecture sheets'),
        __('Model tests with leaderboard'),
        $course->bundledBook ? __('Printed book: :t', ['t' => $course->bundledBook->title]) : null,
        __('Recorded classes to watch anytime'),
        $course->access_days ? __('Access for :n days', ['n' => num($course->access_days)]) : null,
    ]));
    $outcomes = $course->outcomes ?: ($course->benefits ?: []);
    $teachers = collect([$course->instructor])->merge($course->openBatches->pluck('instructor'))->filter()->unique('id');
    $teacherProfiles = $teachers->isNotEmpty() && Route::has('teachers.show')
        ? \App\Models\TeamMember::publicProfiles()->whereIn('user_id', $teachers->pluck('id'))->pluck('slug', 'user_id')
        : collect();
    $ldJson = ['@context' => 'https://schema.org', '@type' => 'Course', 'name' => $course->label(), 'description' => \Illuminate\Support\Str::limit(strip_tags($course->excerpt ?: $course->description), 300), 'provider' => ['@type' => 'Organization', 'name' => setting('site_name', 'Smart Vision Academy'), 'sameAs' => url('/')], 'offers' => ['@type' => 'Offer', 'price' => (string) $course->price(), 'priceCurrency' => 'BDT', 'availability' => 'https://schema.org/InStock', 'url' => $course->url()]];
    if ($rating) {
        $ldJson['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rating, 'reviewCount' => $reviews->count()];
    }
    if ($teachers->isNotEmpty()) {
        $ldJson['instructor'] = $teachers->map(fn ($t) => array_filter(['@type' => 'Person', 'name' => $t->name, 'jobTitle' => $t->designation, 'image' => $t->avatar ? media($t->avatar) : null]))->values()->all();
    }
    $ldJson['hasCourseInstance'] = array_filter([
        '@type' => 'CourseInstance',
        'courseMode' => $course->mode === 'offline' ? 'Onsite' : ($course->mode === 'hybrid' ? 'Blended' : 'Online'),
        'courseWorkload' => $course->duration_months ? 'P'.max(1, (int) round($course->duration_months * 4)).'W' : null,
        'inLanguage' => 'bn',
    ]);
    if ($course->level) {
        $ldJson['educationalLevel'] = \App\Models\Course::LEVELS[$course->level] ?? $course->level;
    }
    $crumbsLd = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('Home'), 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('All courses'), 'item' => route('courses.index')],
        $course->category ? ['@type' => 'ListItem', 'position' => 3, 'name' => $course->category->label(), 'item' => route('courses.index', ['category' => $course->category->slug])] : null,
        ['@type' => 'ListItem', 'position' => $course->category ? 4 : 3, 'name' => $course->label(), 'item' => $course->url()],
    ]))];
@endphp

@push('head')
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ldJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($crumbsLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
<section class="tc-hero {{ $course->heroImage() ? 'has-photo' : '' }}" @if ($course->heroImage()) style="--hero-img: url('{{ $course->heroImage() }}')" @endif>
    <div class="container tc-hero-in">
        <nav class="tl-crumbs light" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> {!! icon('chevron-right') !!} <a href="{{ route('courses.index') }}">{{ __('All courses') }}</a>@if ($course->category) {!! icon('chevron-right') !!} <a href="{{ route('courses.index', ['category' => $course->category->slug]) }}">{{ $course->category->label() }}</a>@endif</nav>
        <h1>{{ $course->label() }}</h1>
        @if ($course->summary())<p>{{ $course->summary() }}</p>@endif
        <div class="tc-meta">
            @if ($rating)<span class="rate">{!! icon('star') !!} {{ num(number_format($rating, 1)) }} <small>({{ __(':count reviews', ['count' => num($reviews->count())]) }})</small></span>@endif
            @if ($enrolledCount >= 5)<span>{!! icon('users') !!} {{ __(':count students enrolled', ['count' => num($enrolledCount)]) }}</span>@endif
            @if ($course->duration)<span>{!! icon('clock') !!} {{ local_duration($course->duration) }}</span>@endif
        </div>
    </div>
</section>

<section class="tc-body">
    <div class="container tc-grid">
        <div class="tc-main">
            @if ($course->description)
                <div class="tc-block">
                    <h2>{{ __('About the course') }}</h2>
                    <div class="rm" x-data="readMore" :class="stateClass">
                        <div class="rm-body prose" x-ref="body" id="about-text">{!! $course->description !!}</div>
                        <button type="button" class="rm-btn" x-show="tall" @click="toggle" :aria-expanded="expanded" aria-controls="about-text">
                            <span x-show="isClosed">{{ __('See more') }}</span><span x-show="open">{{ __('See less') }}</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                        </button>
                    </div>
                </div>
            @endif

            @php $sampleVideo = $course->intro_video ?: $course->modules->flatMap->lessons->first(fn ($l) => $l->is_preview && video_embed($l->video_url))?->video_url; @endphp
            @if ($sampleVideo && video_embed($sampleVideo))
                <div class="tc-block">
                    <h2>{{ __('Watch a sample class') }}</h2>
                    @include('site.partials.lite-video', ['url' => $sampleVideo, 'title' => $course->label()])
                </div>
            @endif

            @if ($teachers->isNotEmpty())
                <div class="tc-block">
                    <h2>{{ __('Course instructors') }}</h2>
                    <div class="tc-teachers">
                        @foreach ($teachers as $t)
                            @php $profile = isset($teacherProfiles[$t->id]) ? route('teachers.show', $teacherProfiles[$t->id]) : null; @endphp
                            <div class="tc-teacher">
                                <span class="av">@if ($t->avatar)<img src="{{ media($t->avatar) }}" alt="{{ $t->name }}" loading="lazy" width="64" height="64">@else{{ initials($t->name) }}@endif</span>
                                <div>@if ($profile)<a href="{{ $profile }}"><strong>{{ $t->name }}</strong></a>@else<strong>{{ $t->name }}</strong>@endif @if ($t->designation)<span>{{ $t->designation }}</span>@endif @if ($t->bio)<small>{{ \Illuminate\Support\Str::limit($t->bio, 120) }}</small>@endif
                                    @if ($profile)<a href="{{ $profile }}" class="tc-profile">{{ __('View profile') }} {!! icon('arrow-right') !!}</a>@endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($outcomes)
                <div class="tc-block">
                    <h2>{{ __('What you will learn') }}</h2>
                    <ul class="tc-learn">@foreach ($outcomes as $o)<li>{!! icon('check') !!} <span>{{ $o }}</span></li>@endforeach</ul>
                </div>
            @endif

            @if ($course->modules->isNotEmpty())
                <div class="tc-block">
                    <h2>{{ __('Course content') }}</h2>
                    <p class="tc-sub">{{ __(':m sections · :l lectures', ['m' => num($course->modules->count()), 'l' => num($lessonTotal)]) }}</p>
                    @php $bySubject = $course->modules->groupBy(fn ($m) => $m->subject?->label() ?? __('General')); @endphp
                    @foreach ($bySubject as $subjectName => $subModules)
                        @php $subLectures = $subModules->flatMap->lessons->whereIn('type', ['video', 'live'])->count(); @endphp
                        <div class="tc-subject">
                            <div class="tc-subject-head"><h3>{{ $subjectName }}</h3><span>{{ __(':n lectures', ['n' => num($subLectures)]) }}</span></div>
                            <div class="tc-acc">
                                @foreach ($subModules as $m)
                                    <details @if ($loop->parent->first && $loop->first) open @endif>
                                        <summary><span class="t">{{ $m->title }}</span><span class="c">{{ __(':count lectures', ['count' => num($m->lessons->count())]) }}</span>{!! icon('chevron-down', 'icon caret') !!}</summary>
                                        <ol>
                                            @foreach ($m->lessons as $l)
                                                <li>{!! icon($l->typeIcon()) !!}<span>{{ $l->title }}</span>@if ($l->is_preview && $l->video_url)<b class="pv">{{ __('Preview') }}</b>@else{!! icon('lock', 'icon lk') !!}@endif</li>
                                            @endforeach
                                        </ol>
                                    </details>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($course->syllabus)
                <div class="tc-block"><h2>{{ __('Syllabus') }}</h2><div class="prose">{!! $course->syllabus !!}</div></div>
            @endif

            @if ($course->eligibility)
                <div class="tc-block"><h2>{{ __('Who can join') }}</h2><p>{{ $course->eligibility }}</p></div>
            @endif

            @if ($course->faqs)
                <div class="tc-block">
                    <h2>{{ __('Frequently asked questions') }}</h2>
                    <div class="faq-list">@foreach ($course->faqs as $f)<details><summary>{{ $f['label'] }} {!! icon('plus') !!}</summary><div class="answer">{{ $f['value'] }}</div></details>@endforeach</div>
                </div>
            @endif

            <div class="tc-block" id="reviews">
                <h2>{{ __('Student reviews') }}</h2>
                @include('site.stories.partials.assets')
                @include('site.stories.partials.rating-summary', ['course' => $course])
                @forelse ($reviews as $r)
                    <div class="tc-review"><span class="av">{{ $r->isAnonymous() ? 'SV' : initials($r->name) }}</span><div><strong>{{ $r->displayName() }}</strong>@if ($r->is_verified)<span class="st-verified">{!! icon('check-circle') !!} {{ __('Verified student') }}</span>@endif<span class="stars">@for ($k = 1; $k <= 5; $k++){!! icon('star', 'icon '.($k <= $r->rating ? 'on' : '')) !!}@endfor</span><p>{{ $r->body }}</p><small>{{ local_date($r->created_at) }}</small></div></div>
                @empty
                    <p class="tc-sub">{{ __('No reviews yet.') }}</p>
                @endforelse
                @if ($enrollment && in_array($enrollment->status, ['approved', 'completed', 'expired'], true))
                    <form method="POST" action="{{ route('courses.review', $course->slug) }}" class="tc-review-form">
                        @csrf
                        <h3>{{ $myReview ? __('Update your review') : __('Write a review') }}</h3>
                        <div class="tc-stars-pick">@for ($k = 5; $k >= 1; $k--)<input type="radio" name="rating" id="rt{{ $k }}" value="{{ $k }}" @checked(($myReview->rating ?? 5) == $k)><label for="rt{{ $k }}" title="{{ $k }}">{!! icon('star') !!}</label>@endfor</div>
                        <textarea class="textarea" name="body" required minlength="10" maxlength="1000" placeholder="{{ __('How did this course help you?') }}">{{ old('body', $myReview->body ?? '') }}</textarea>
                        @include('site.stories.partials.name-choice', ['current' => $myReview->display_mode ?? 'full'])
                        <button class="tbtn tbtn-green">{{ __('Submit review') }}</button>
                    </form>
                @endif
            </div>
        </div>

        <aside class="tc-side">
            <div class="tc-card">
                <div class="media">@if ($course->thumbnail)<img src="{{ media($course->thumbnail) }}" alt="{{ $course->label() }}" width="600" height="375">@endif</div>
                <div class="body">
                    <div class="tc-price">
                        @if ($course->isFree())
                            <strong class="free">{{ __('Free') }}</strong>
                        @else
                            <strong>{{ money($course->price()) }}</strong>
                            @if ($course->hasDiscount())<del>{{ money($course->fee) }}</del><span class="off">{{ num($off) }}% {{ __('OFF') }}</span>@endif
                        @endif
                    </div>

                    @if ($active)
                        <a href="{{ route('student.courses.show', $enrollment) }}" class="tbtn tbtn-green tc-cta">{!! icon('play-circle') !!} {{ __('Go to course content') }}</a>
                        @if ($course->whatsapp_group_url)<a href="{{ $course->whatsapp_group_url }}" target="_blank" rel="noopener" class="tbtn tc-wa">{!! icon('whatsapp') !!} {{ __('Join the WhatsApp group') }}</a>@endif
                    @elseif ($enrollment && $enrollment->isEditable())
                        <div class="alert alert-warn small mb-2">{{ __('Your application :no is :status.', ['no' => $enrollment->enrollment_no, 'status' => __(strtolower($enrollment->statusLabel()))]) }}</div>
                        <a href="{{ route('student.enrollments.edit', $enrollment) }}" class="tbtn tbtn-ghostdark tc-cta">{{ __('View application') }}</a>
                    @elseif ($course->isOpen())
                        <a href="{{ route('courses.enroll', $course->slug) }}" class="tbtn tbtn-green tc-cta">{{ $course->isFree() ? __('Join for free') : __('Enroll now') }} {!! icon('arrow-right') !!}</a>
                    @else
                        <button class="tbtn tc-cta" disabled>{{ __('Admission closed') }}</button>
                    @endif
                    <div class="fav-slot">@include('site.partials.fav-button', ['item' => $course])</div>
                    @if ($enrolledCount >= 5)<p class="tc-enrolled">{!! icon('users') !!} {{ __(':count students enrolled', ['count' => num($enrolledCount)]) }}</p>@endif
                    @unless ($active)
                        @include('site.grow.partials.batch-countdown', ['course' => $course])
                        @include('site.grow.partials.social-proof', ['course' => $course])
                    @endunless

                    <h4>{{ __('This course includes') }}</h4>
                    <ul class="tc-feat">@foreach ($features as $ft)<li>{!! icon('check-circle') !!} {{ $ft }}</li>@endforeach</ul>

                    @if (setting('phone'))
                        <a href="{{ phone_href(setting('phone')) }}" class="tc-help">{!! icon('phone') !!}<span><small>{{ __('Call for details') }}</small><b>{{ phone_display(setting('phone')) }}</b></span></a>
                    @endif
                </div>
            </div>
        </aside>
    </div>
</section>

<div class="mobile-cta">
    <div class="price">@if ($course->isFree())<strong class="free">{{ __('Free') }}</strong>@else<strong>{{ money($course->price()) }}</strong>@if ($course->hasDiscount())<del>{{ money($course->fee) }}</del>@endif @endif</div>
    @if ($active)
        <a href="{{ route('student.courses.show', $enrollment) }}" class="tbtn tbtn-green">{{ __('Course content') }}</a>
    @elseif ($course->isOpen() && ! ($enrollment && $enrollment->isEditable()))
        <a href="{{ route('courses.enroll', $course->slug) }}" class="tbtn tbtn-green">{{ __('Enroll now') }}</a>
    @endif
</div>

@if ($related->isNotEmpty())
    <section class="tsec tsec-grey">
        <div class="container">
            <div class="thead"><h2>{{ __('Related courses') }}</h2></div>
            @include('site.partials.carousel', ['items' => $related, 'type' => 'course'])
        </div>
    </section>
@endif
@endsection
