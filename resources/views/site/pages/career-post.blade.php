@extends('layouts.site')
@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: $post->excerpt)
@section('og_image', media($post->image) ?? '')

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Career' => route('career'), $post->title => null], 'kicker' => $post->typeLabel(), 'title' => $post->title, 'text' => $post->excerpt])

<section class="page-body">
    <div class="container detail-layout">
        <article>
            <div class="sv-byline">
                <span class="tag tag-teal">{{ $post->typeLabel() }}</span>
                @if ($post->author)<span>{!! icon('user') !!} {{ $post->author }}</span>@endif
                @if ($post->reviewer)<span>{!! icon('check-circle') !!} Reviewed by {{ $post->reviewer }}</span>@endif
                <span>{!! icon('calendar') !!} Published {{ dhaka_date($post->created_at) }}</span>
                @if ($post->updated_at && $post->updated_at->gt($post->created_at->copy()->addDay()))<span>Updated {{ dhaka_date($post->updated_at) }}</span>@endif
            </div>
            @if ($post->country || $post->study_level || $post->funding_type || $post->deadline)
                <dl class="sv-factgrid">
                    @if ($post->country)<div><dt>Country</dt><dd>{{ $post->country }}</dd></div>@endif
                    @if ($post->study_level)<div><dt>Study level</dt><dd>{{ $post->study_level }}</dd></div>@endif
                    @if ($post->funding_type)<div><dt>Funding</dt><dd>{{ $post->funding_type }}</dd></div>@endif
                    @if ($post->deadline)<div><dt>Deadline</dt><dd>{{ dhaka_date($post->deadline) }} <span class="sv-status {{ $post->isOpen() ? 'open' : 'closed' }}">{{ $post->isOpen() ? 'Open' : 'Closed' }}</span></dd></div>@endif
                </dl>
            @endif
            @if ($post->image)<img src="{{ media($post->image) }}" alt="{{ $post->title }}" style="border-radius:22px;margin-bottom:1.6rem">@endif
            @if ($post->video_url && video_embed($post->video_url))<div class="video-frame mb-3"><iframe src="{{ video_embed($post->video_url) }}" title="{{ $post->title }}" allowfullscreen loading="lazy"></iframe></div>@endif
            <div class="prose">{!! $post->body !!}</div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                @if ($post->file)<a href="{{ media($post->file) }}" class="btn btn-primary" target="_blank" rel="noopener">{!! icon('download') !!} Download</a>@endif
                @if ($post->external_url)<a href="{{ $post->external_url }}" class="btn btn-outline" target="_blank" rel="noopener">{!! icon('external') !!} Official link</a>@endif
            </div>
            @if ($post->sources)
                <div class="sv-sources"><h3>Sources</h3><ul>@foreach (preg_split('/\r\n|\r|\n/', trim($post->sources)) as $src)@if (trim($src) !== '')<li>{{ $src }}</li>@endif @endforeach</ul></div>
            @endif
        </article>
        <aside>
            <div class="summary-card">
                @if ($post->deadline)<div class="alert alert-warn">Deadline: <strong>{{ dhaka_date($post->deadline) }}</strong></div>@endif
                <h3>Need guidance?</h3>
                <p class="small muted">Our counsellors help with applications, documents and interviews.</p>
                <a href="{{ $post->service ? $post->service->url().'#enquiry' : route('career').'#counselling' }}" class="btn btn-accent btn-block">{{ $post->service ? 'Request '.$post->service->title : 'Request counselling' }}</a>
            </div>
            @foreach ($more as $m)
                <a href="{{ route('career.show', $m->slug) }}" class="res-card mt-2"><span class="res-icon">{!! icon('briefcase') !!}</span><span><span class="tag tag-teal">{{ $m->typeLabel() }}</span><h3>{{ $m->title }}</h3></span></a>
            @endforeach
        </aside>
    </div>
</section>
@endsection
