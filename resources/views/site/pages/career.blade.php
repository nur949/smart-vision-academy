@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Career and higher education'))
@section('description', __(setting('career_text', 'Post Basic, MPH and MSN pathways, scholarships, job opportunities, CV and interview guidance.')))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Career and Research' => null], 'title' => setting('career_title', 'Career, Higher Education and Research'), 'text' => setting('career_text', 'Choose your goal, explore guidance and request relevant support.')])

<section class="page-body">
    <div class="container">
        @if ($services->isNotEmpty())
            <div class="sv-services">
                @php
                    // A photo per goal until staff upload their own in Admin > Services.
                    $svPhotos = ['career' => 'uploads/seed/career/career-nursing-cv.webp', 'higher_education' => 'uploads/seed/career/career-post-basic-pathway.webp', 'research' => 'uploads/seed/career/career-research-proposal.webp'];
                @endphp
                @foreach ($services as $s)
                    @php $svImg = media($s->image ?: ($svPhotos[$s->group] ?? null)); @endphp
                    <article class="sv-service sv-card-img sv-{{ $s->group }}">
                        <a href="{{ $s->url() }}" class="sv-media" tabindex="-1" aria-hidden="true">
                            @if ($svImg)<img src="{{ $svImg }}" alt="" width="640" height="360" loading="lazy" decoding="async">@endif
                        </a>
                        <div class="sv-body">
                            <span class="sv-ic">{!! icon($s->icon ?: 'compass') !!}</span>
                            <h2><a href="{{ $s->url() }}">{{ $s->title }}</a></h2>
                            <p>{{ $s->excerpt }}</p>
                            <div class="sv-actions"><a href="{{ $s->url() }}" class="btn btn-outline btn-sm">{{ __('View details') }}</a><a href="{{ $s->url() }}#enquiry" class="btn btn-primary btn-sm">{{ __('Request guidance') }}</a></div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Only the guide list reloads when a filter is picked; the service cards and forms stay put. --}}
        <div id="list-region" x-data="ajaxRegion" :class="busyClass">
        <div class="ml-head mt-4"><h2>{{ __('Guides and opportunities') }}</h2></div>
        <form class="tl-search mb-2" method="GET" role="search" style="max-width:420px">
            @if (request('type'))<input type="hidden" name="type" value="{{ request('type') }}">@endif
            {!! icon('search') !!}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search guides, scholarships, research') }}">
        </form>
        <div class="blog-bar">
            <a href="{{ route('career') }}" class="{{ request('type') ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach (\App\Models\Taxonomy::CAREER_TYPES as $k => $l)<a href="{{ route('career', ['type' => $k]) }}" class="{{ request('type') === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
        </div>
        @if ($posts->count())
            @php
                $lead = $posts->first();
                $side = $posts->slice(1, 1)->first();
                $rest = $posts->slice($side ? 2 : 1);
            @endphp
            <div class="blog-top">
                <a href="{{ route('career.show', $lead->slug) }}" class="blog-lead">
                    @if ($lead->image)<img src="{{ media($lead->image) }}" alt="{{ $lead->title }}" loading="lazy">@endif
                    <span class="txt"><span class="tg">{{ __($lead->typeLabel()) }}</span><strong>{{ $lead->title }}</strong><span>{{ \Illuminate\Support\Str::limit($lead->excerpt, 180) }}</span></span>
                </a>
                @if ($side)
                    <a href="{{ route('career.show', $side->slug) }}" class="blog-card">
                        <span class="ph">@if ($side->image)<img src="{{ media($side->image) }}" alt="{{ $side->title }}" loading="lazy">@endif</span>
                        <span class="bd"><span class="tg">{{ __($side->typeLabel()) }}</span><strong>{{ $side->title }}</strong><span class="ex">{{ \Illuminate\Support\Str::limit($side->excerpt, 150) }}</span></span>
                    </a>
                @endif
            </div>
            @if ($rest->isNotEmpty())
                <div class="blog-grid">
                    @foreach ($rest as $p)
                        <a href="{{ route('career.show', $p->slug) }}" class="blog-card">
                            <span class="ph">@if ($p->image)<img src="{{ media($p->image) }}" alt="{{ $p->title }}" loading="lazy">@endif</span>
                            <span class="bd"><span class="meta"><span class="tg">{{ __($p->typeLabel()) }}</span>@if ($p->deadline)<span>{!! icon('calendar') !!} {{ local_date($p->deadline) }}</span><span class="sv-status {{ $p->isOpen() ? 'open' : 'closed' }}">{{ $p->isOpen() ? __('Open') : __('Closed') }}</span>@endif</span><strong>{{ $p->title }}</strong>@if ($p->country || $p->study_level)<span class="sv-facts">{{ collect([$p->country, $p->study_level, $p->funding_type])->filter()->implode(' · ') }}</span>@endif<span class="ex">{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</span></span>
                        </a>
                    @endforeach
                </div>
            @endif
            {{ $posts->links() }}
        @else
            <div class="empty">{!! icon('briefcase') !!}<h3>{{ __('Nothing here yet') }}</h3></div>
        @endif
        </div>

        @if ($resources->isNotEmpty() || $books->isNotEmpty())
            <div class="ml-head mt-4"><h2>{{ __('CV and career resources') }}</h2></div>
            <div class="res-grid">@foreach ($resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
            @if ($books->isNotEmpty())<h3 class="cr-subhead">{{ __('Books for your career') }}</h3><div class="book-grid">@foreach ($books as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>@endif
        @endif

        <div class="split mt-4" style="align-items:start" id="counselling">
            <div>
                <h2>{{ __('Talk to a career counsellor') }}</h2>
                <p class="muted">{{ __('Not sure between Post Basic, MPH or a job abroad? Tell us about yourself and a counsellor will call you.') }}</p>
                <ul class="include-list"><li>{!! icon('check-circle') !!} {{ __('Higher study planning and admission guidance') }}</li><li>{!! icon('check-circle') !!} {{ __('Scholarship and application timelines') }}</li><li>{!! icon('check-circle') !!} {{ __('CV, cover letter and interview preparation') }}</li></ul>
            </div>
            @include('site.pages.inquiry-form', ['department' => 'career', 'heading' => 'Request counselling', 'subject' => __('Career counselling')])
        </div>
    </div>
</section>
@endsection
