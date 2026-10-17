@extends('layouts.site')
@section('title', $notice->meta_title ?: $notice->title)
@section('description', $notice->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($notice->body), 160))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Notices' => route('notices.index'), $notice->categoryLabel() => null], 'kicker' => $notice->categoryLabel().' notice', 'title' => $notice->title, 'text' => 'Published '.dhaka_time($notice->publishedAt())])

<section class="page-body">
    <div class="container detail-layout">
        <article class="form-card">
            @if ($notice->expires_at && $notice->expires_at->isPast())<div class="alert alert-warn">This notice is archived.</div>@endif
            <div class="prose">{!! $notice->body ?: '<p>See the attachment.</p>' !!}</div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                @if ($notice->attachment)<a href="{{ media($notice->attachment) }}" target="_blank" rel="noopener" class="btn btn-primary">{!! icon('download') !!} Download attachment</a>@endif
                @if ($notice->external_url)<a href="{{ $notice->external_url }}" target="_blank" rel="noopener" class="btn btn-outline">{!! icon('external') !!} Open link</a>@endif
                @if ($notice->course)<a href="{{ $notice->course->url() }}" class="btn btn-outline">{!! icon('graduation') !!} {{ $notice->course->title }}</a>@endif
            </div>
        </article>
        <aside>
            <h3>More notices</h3>
            <div class="notice-list">@foreach ($more as $m)@include('site.partials.notice-row', ['notice' => $m])@endforeach</div>
        </aside>
    </div>
</section>
@endsection
