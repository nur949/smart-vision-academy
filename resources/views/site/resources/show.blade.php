@extends('layouts.site')
@section('title', $resource->meta_title ?: $resource->title)
@section('description', $resource->meta_description ?: ($resource->description ?: __($resource->typeLabel())))

@php
    $embed = video_embed($resource->video_url);
    $isPdf = $resource->file && str_ends_with(strtolower($resource->file), '.pdf');
    $isImg = $resource->file && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $resource->file);
    $u = auth()->user();
@endphp

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Free resources' => route('resources.index'), $resource->title => null], 'kicker' => $resource->typeLabel(), 'title' => $resource->title, 'text' => $resource->description])

<section class="page-body res-page">
    <div class="container lesson-layout">
        <div>
            @if ($error)
                <div class="empty">{!! icon('lock') !!}<h3>{{ __('This resource is for enrolled students') }}</h3><p>{{ $error }}</p>
                    @if ($resource->course)<a href="{{ $resource->course->url() }}" class="btn btn-primary">{{ __('View the course') }}</a>@endif
                </div>
            @else
                @if ($embed)
                    <div class="player mb-3 {{ (string) setting('lms_block_copy', '1') === '1' && $resource->access !== 'public' ? 'no-copy' : '' }}">
                        <iframe src="{{ $embed }}" title="{{ $resource->title }}" allowfullscreen allow="encrypted-media; picture-in-picture"></iframe>
                        @if ($u && $resource->access !== 'public' && (string) setting('lms_watermark', '1') === '1')<span class="watermark">{{ $u->name }} · {{ $u->phone }}</span>@endif
                    </div>
                @endif
                @if ($isPdf)
                    <div class="pdf-frame mb-3"><iframe src="{{ route('resources.file', $resource->slug) }}#toolbar={{ $resource->allow_download ? 1 : 0 }}" title="{{ $resource->title }}"></iframe></div>
                @elseif ($isImg)
                    <img src="{{ route('resources.file', $resource->slug) }}" alt="{{ $resource->title }}" style="border-radius:18px" class="mb-3">
                @endif
                <div style="display:flex;gap:.7rem;flex-wrap:wrap">
                    @if ($resource->file && $resource->allow_download)<a href="{{ route('resources.file', [$resource->slug, 'download' => 1]) }}" class="btn btn-primary">{!! icon('download') !!} {{ __('Download') }}</a>@endif
                    @if ($resource->file && ! $isPdf && ! $isImg && ! $resource->allow_download)<a href="{{ route('resources.file', $resource->slug) }}" class="btn btn-primary" target="_blank" rel="noopener">{!! icon('file-text') !!} {{ __('Open file') }}</a>@endif
                    @if ($resource->external_url)<a href="{{ $resource->external_url }}" class="btn btn-outline" target="_blank" rel="noopener">{!! icon('external') !!} {{ __('Open link') }}</a>@endif
                    @if ($resource->page_count || $resource->file_size || $resource->edition || $resource->duration)<p class="small muted" style="width:100%">{{ collect([$resource->page_count ? __(':n pages', ['n' => num($resource->page_count)]) : null, $resource->file_size, $resource->edition ? __('Edition: :edition', ['edition' => $resource->edition]) : null, $resource->duration ? __('Duration: :duration', ['duration' => $resource->duration]) : null, __('Updated :date', ['date' => local_date($resource->updated_at, 'd M Y')])])->filter()->implode(' · ') }}</p>@endif
                    @if ($resource->exam)<a href="{{ route('exams.show', $resource->exam->slug) }}" class="btn btn-accent">{!! icon('timer') !!} {{ __('Start the model test in Question Bank') }}</a>@endif
                </div>
            @endif
        </div>
        <aside>
            <div class="summary-card">
                <h3>{{ __('About this resource') }}</h3>
                <div class="sum-row"><span>{{ __('Type') }}</span><span>{{ __($resource->typeLabel()) }}</span></div>
                <div class="sum-row"><span>{{ __('Access') }}</span><span>{{ __(\App\Models\Taxonomy::ACCESS_LEVELS[$resource->access]) }}</span></div>
                <div class="sum-row"><span>{{ __('Views') }}</span><span>{{ num(number_format($resource->view_count)) }}</span></div>
                @if ($resource->book)
                    <hr style="border:0;border-top:1px solid var(--line);margin:1rem 0">
                    <div class="small muted">{{ __('From the book') }}</div>
                    <a href="{{ $resource->book->url() }}" class="link-arrow">{{ $resource->book->title }} {!! icon('arrow-right') !!}</a>
                @endif
            </div>
            @if ($related->isNotEmpty())
                <div class="grid mt-2" style="gap:12px">@foreach ($related as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
            @endif
        </aside>
    </div>
</section>
@endsection
