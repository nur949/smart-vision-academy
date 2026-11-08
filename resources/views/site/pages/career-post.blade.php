@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $post->meta_title ?: $post->title)
@section('description', $post->meta_description ?: $post->excerpt)
@section('og_image', media($post->image) ?? '')

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Career' => route('career'), $post->title => null], 'kicker' => __($post->typeLabel()), 'title' => $post->title, 'text' => $post->excerpt])

<section class="page-body">
    <div class="container detail-layout">
        <article>
            <div class="sv-byline">
                <span class="tag tag-teal">{{ __($post->typeLabel()) }}</span>
                @if ($post->author)<span>{!! icon('user') !!} {{ $post->author }}</span>@endif
                @if ($post->reviewer)<span>{!! icon('check-circle') !!} {{ __('Reviewed by :name', ['name' => $post->reviewer]) }}</span>@endif
                <span>{!! icon('calendar') !!} {{ __('Published :date', ['date' => local_date($post->created_at)]) }}</span>
                @if ($post->updated_at && $post->updated_at->gt($post->created_at->copy()->addDay()))<span>{{ __('Updated :date', ['date' => local_date($post->updated_at)]) }}</span>@endif
            </div>
            @if ($post->country || $post->study_level || $post->funding_type || $post->deadline)
                <dl class="sv-factgrid">
                    @if ($post->country)<div><dt>{{ __('Country') }}</dt><dd>{{ $post->country }}</dd></div>@endif
                    @if ($post->study_level)<div><dt>{{ __('Study level') }}</dt><dd>{{ $post->study_level }}</dd></div>@endif
                    @if ($post->funding_type)<div><dt>{{ __('Funding') }}</dt><dd>{{ $post->funding_type }}</dd></div>@endif
                    @if ($post->deadline)<div><dt>{{ __('Deadline') }}</dt><dd>{{ local_date($post->deadline) }} <span class="sv-status {{ $post->isOpen() ? 'open' : 'closed' }}">{{ $post->isOpen() ? __('Open') : __('Closed') }}</span></dd></div>@endif
                </dl>
            @endif
            @if ($post->image)<img src="{{ media($post->image) }}" alt="{{ $post->title }}" style="border-radius:22px;margin-bottom:1.6rem">@endif
            @if ($post->video_url && video_embed($post->video_url))<div class="video-frame mb-3"><iframe src="{{ video_embed($post->video_url) }}" title="{{ $post->title }}" allowfullscreen loading="lazy"></iframe></div>@endif
            <div class="prose">{!! $post->body !!}</div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                @include('site.partials.fav-button', ['item' => $post])
                @if ($post->file)<a href="{{ media($post->file) }}" class="btn btn-primary" target="_blank" rel="noopener">{!! icon('download') !!} {{ __('Download') }}</a>@endif
                @if ($post->external_url)<a href="{{ $post->external_url }}" class="btn btn-outline" target="_blank" rel="noopener">{!! icon('external') !!} {{ __('Official link') }}</a>@endif
            </div>
            @if ($post->sources)
                <div class="sv-sources"><h3>{{ __('Sources') }}</h3><ul>@foreach (preg_split('/\r\n|\r|\n/', trim($post->sources)) as $src)@if (trim($src) !== '')<li>{{ $src }}</li>@endif @endforeach</ul></div>
            @endif
        </article>
        <aside>
            <div class="summary-card">
                @if ($post->deadline)<div class="alert alert-warn">{{ __('Deadline') }}: <strong>{{ local_date($post->deadline) }}</strong></div>@endif
                <h3>{{ __('Need guidance?') }}</h3>
                <p class="small muted">{{ __('Our counsellors help with applications, documents and interviews.') }}</p>
                <a href="{{ $post->service ? $post->service->url().'#enquiry' : route('career').'#counselling' }}" class="btn btn-accent btn-block">{{ $post->service ? __('Request :service', ['service' => $post->service->title]) : __('Request counselling') }}</a>
            </div>
            @foreach ($more as $m)
                <a href="{{ route('career.show', $m->slug) }}" class="res-card mt-2"><span class="res-icon">{!! icon('briefcase') !!}</span><span><span class="tag tag-teal">{{ __($m->typeLabel()) }}</span><h3>{{ $m->title }}</h3></span></a>
            @endforeach
        </aside>
    </div>
</section>
@endsection
