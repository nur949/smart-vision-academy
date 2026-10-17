@extends('layouts.site')
@section('title', 'Career and higher education')
@section('description', setting('career_text', 'Post Basic, MPH and MSN pathways, scholarships, job opportunities, CV and interview guidance.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Career and higher education' => null], 'title' => setting('career_title', 'Plan your *next step*'), 'text' => setting('career_text', 'Post Basic, MPH and MSN pathways, scholarships, opportunities and CV help. Book a counselling session any time.')])

<section class="page-body" id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="container">
        <div class="blog-bar">
            <a href="{{ route('career') }}" class="{{ request('type') ? '' : 'active' }}">All</a>
            @foreach (\App\Models\Taxonomy::CAREER_TYPES as $k => $l)<a href="{{ route('career', ['type' => $k]) }}" class="{{ request('type') === $k ? 'active' : '' }}">{{ $l }}</a>@endforeach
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
                    <span class="txt"><span class="tg">{{ $lead->typeLabel() }}</span><strong>{{ $lead->title }}</strong><span>{{ \Illuminate\Support\Str::limit($lead->excerpt, 180) }}</span></span>
                </a>
                @if ($side)
                    <a href="{{ route('career.show', $side->slug) }}" class="blog-card">
                        <span class="ph">@if ($side->image)<img src="{{ media($side->image) }}" alt="{{ $side->title }}" loading="lazy">@endif</span>
                        <span class="bd"><span class="tg">{{ $side->typeLabel() }}</span><strong>{{ $side->title }}</strong><span class="ex">{{ \Illuminate\Support\Str::limit($side->excerpt, 150) }}</span></span>
                    </a>
                @endif
            </div>
            @if ($rest->isNotEmpty())
                <div class="blog-grid">
                    @foreach ($rest as $p)
                        <a href="{{ route('career.show', $p->slug) }}" class="blog-card">
                            <span class="ph">@if ($p->image)<img src="{{ media($p->image) }}" alt="{{ $p->title }}" loading="lazy">@endif</span>
                            <span class="bd"><span class="meta"><span class="tg">{{ $p->typeLabel() }}</span>@if ($p->deadline)<span>{!! icon('calendar') !!} {{ dhaka_date($p->deadline) }}</span>@endif</span><strong>{{ $p->title }}</strong><span class="ex">{{ \Illuminate\Support\Str::limit($p->excerpt, 120) }}</span></span>
                        </a>
                    @endforeach
                </div>
            @endif
            {{ $posts->links() }}
        @else
            <div class="empty">{!! icon('briefcase') !!}<h3>Nothing here yet</h3></div>
        @endif

        @if ($resources->isNotEmpty() || $books->isNotEmpty())
            <div class="ml-head mt-4"><h2>CV and career resources</h2></div>
            <div class="res-grid">@foreach ($resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
            @if ($books->isNotEmpty())<div class="book-grid mt-3">@foreach ($books as $b)@include('site.partials.book-card', ['book' => $b])@endforeach</div>@endif
        @endif

        <div class="split mt-4" style="align-items:start" id="counselling">
            <div>
                <h2>Talk to a career counsellor</h2>
                <p class="muted">Not sure between Post Basic, MPH or a job abroad? Tell us about yourself and a counsellor will call you.</p>
                <ul class="include-list"><li>{!! icon('check-circle') !!} Higher study planning and admission guidance</li><li>{!! icon('check-circle') !!} Scholarship and application timelines</li><li>{!! icon('check-circle') !!} CV, cover letter and interview preparation</li></ul>
            </div>
            @include('site.pages.inquiry-form', ['department' => 'career', 'heading' => 'Request counselling', 'subject' => 'Career counselling'])
        </div>
    </div>
</section>
@endsection
