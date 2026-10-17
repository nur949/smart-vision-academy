@extends('layouts.site')
@section('title', 'Free model tests and exams')
@section('description', setting('tests_text', 'Free online model tests with timer, negative marking, instant results and merit lists.'))

@section('content')
@if ($hub)
    <section class="tx-hero-wrap">
        <div class="container">
            <div class="tx-hero">
                @if (! empty($heroMosaic))<div class="hero-mosaic" aria-hidden="true">@foreach ($heroMosaic as $m)<img src="{{ media($m) }}" alt="" loading="lazy" width="300" height="188">@endforeach</div>@endif
                <div class="tx-text">
                    <h1><span>Test your preparation.</span> Model tests for every exam in one place</h1>
                    <p>MCQ and written tests for admission, BNMC licensing, recruitment and academic subjects. Timed like the real exam, with negative marking, instant results and a merit list.</p>
                    <a href="#tests" class="ml-btn ml-btn-white">Start now</a>
                </div>
                <div class="tx-chips">
                    <a href="{{ route('exams.index', ['access' => 'public']) }}">{!! icon('gift') !!} Free tests</a>
                    <a href="{{ route('exams.index', ['access' => 'login']) }}">{!! icon('user') !!} Member tests</a>
                    <a href="{{ route('exams.index', ['access' => 'course']) }}">{!! icon('graduation') !!} Course tests</a>
                    <a href="{{ route('exams.lookup') }}">{!! icon('trophy') !!} Find result</a>
                </div>
            </div>
        </div>
    </section>

    <div id="tests">
        @foreach ($rows as $access => [$label, $items])
            <section class="ml-sec {{ $access === 'login' ? 'ml-grey' : ($access === 'course' ? 'ml-dark' : '') }}">
                <div class="container">
                    <div class="ml-head"><h2>{{ $label }}</h2></div>
                    <div class="ml-carousel" data-carousel>
                        <button type="button" class="ml-arrow prev" data-prev aria-label="Previous">{!! icon('chevron-left') !!}</button>
                        <div class="ml-track" data-track>
                            @foreach ($items as $exam)<div class="ml-item">@include('site.partials.test-card', ['exam' => $exam])</div>@endforeach
                        </div>
                        <button type="button" class="ml-arrow next" data-next aria-label="Next">{!! icon('chevron-right') !!}</button>
                    </div>
                </div>
            </section>
        @endforeach
        @if (empty($rows))
            <section class="ml-sec"><div class="container"><div class="empty">{!! icon('timer') !!}<h3>No tests here yet</h3><p>New model tests are added every week.</p></div></div></section>
        @endif
    </div>

    <section class="ml-sec ml-grey">
        <div class="container">
            <div class="tx-how">
                @foreach ([['Subject-wise tests', 'Separate tests for every subject and chapter, following the syllabus.'], ['Just like the real exam', 'A timer, negative marking and automatic submission when time is up.'], ['Instant results', 'See correct, wrong and skipped answers with explanations.'], ['Merit list', 'Ranked by higher marks, then fewer wrong answers, then less time.']] as $i => [$t, $d])
                    <div><span class="n">{{ $i + 1 }}</span><h3>{{ $t }}</h3><p>{{ $d }}</p></div>
                @endforeach
            </div>
        </div>
    </section>
@else
    @include('site.partials.page-hero', ['crumbs' => ['Tests' => route('exams.index'), 'Search' => null], 'title' => 'Model tests', 'text' => 'Search and filter every test.'])
    <section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
        <div class="container">
            <div class="list-toolbar">
                <div class="chips">
                    <a href="{{ route('exams.index') }}" class="chip {{ request('access') ? '' : 'active' }}">All tests</a>
                    <a href="{{ request()->fullUrlWithQuery(['access' => 'public', 'page' => null]) }}" class="chip {{ request('access') === 'public' ? 'active' : '' }}">Free for everyone</a>
                    <a href="{{ request()->fullUrlWithQuery(['access' => 'login', 'page' => null]) }}" class="chip {{ request('access') === 'login' ? 'active' : '' }}">Members</a>
                    <a href="{{ request()->fullUrlWithQuery(['access' => 'course', 'page' => null]) }}" class="chip {{ request('access') === 'course' ? 'active' : '' }}">Course students</a>
                </div>
                <form method="GET" class="search-inline" style="max-width:420px">
                    @foreach (request()->except(['q', 'subject', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    @if ($subjects->isNotEmpty())
                        <select name="subject" class="select" data-autosubmit style="max-width:180px"><option value="">All subjects</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(request('subject') == $id)>{{ $n }}</option>@endforeach</select>
                    @endif
                    <input type="search" name="q" value="{{ request('q') }}" class="input" placeholder="Search tests">
                    <button class="btn btn-dark">{!! icon('search') !!}</button>
                </form>
            </div>
            @if ($exams->count())
                <div class="test-grid">@foreach ($exams as $exam)@include('site.partials.test-card', ['exam' => $exam])@endforeach</div>
                {{ $exams->links() }}
            @else
                <div class="empty">{!! icon('timer') !!}<h3>No tests found</h3><p>Try another filter.</p></div>
            @endif
        </div>
    </section>
@endif

<section class="ml-sec">
    <div class="container grid grid-2">
        <div class="form-card">
            <h2 style="font-size:1.3rem">{!! icon('trophy') !!} Find your result</h2>
            <p class="muted">Took a free test? Enter your Attempt ID and mobile number.</p>
            <a href="{{ route('exams.lookup') }}" class="btn btn-accent">Find result</a>
        </div>
        <div class="form-card">
            <h2 style="font-size:1.3rem">{!! icon('list') !!} Recent merit lists</h2>
            @forelse ($published as $p)
                <a href="{{ route('exams.merit', $p->slug) }}" class="filter-opt">{{ $p->title }} <small>{{ dhaka_date($p->result_published_at) }}</small></a>
            @empty
                <p class="muted mb-0">Merit lists appear here when results are published.</p>
            @endforelse
        </div>
    </div>
</section>
@endsection
