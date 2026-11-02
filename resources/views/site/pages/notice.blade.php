@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $notice->meta_title ?: $notice->title)
@section('description', $notice->meta_description ?: \Illuminate\Support\Str::limit(strip_tags($notice->body), 160))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Notices' => route('notices.index'), $notice->categoryLabel() => null], 'kicker' => $notice->categoryLabel().' notice', 'title' => $notice->title, 'text' => __('Published :date', ['date' => local_date($notice->publishedAt(), 'd M Y, h:i A')])])

<section class="page-body">
    <div class="container detail-layout">
        <article class="form-card">
            @if ($notice->expires_at && $notice->expires_at->isPast())<div class="alert alert-warn">{{ __('This notice is archived.') }}</div>@endif
            <div class="prose">{!! $notice->body ?: '<p>'.e(__('See the attachment.')).'</p>' !!}</div>
            <div style="display:flex;gap:.7rem;flex-wrap:wrap" class="mt-3">
                @if ($notice->attachment)<a href="{{ media($notice->attachment) }}" target="_blank" rel="noopener" class="btn btn-primary">{!! icon('download') !!} {{ __('Download attachment') }}</a>@endif
                @if ($notice->external_url)<a href="{{ $notice->external_url }}" target="_blank" rel="noopener" class="btn btn-outline">{!! icon('external') !!} {{ __('Open link') }}</a>@endif
                @if ($notice->course)<a href="{{ $notice->course->url() }}" class="btn btn-outline">{!! icon('graduation') !!} {{ $notice->course->label() }}</a>@endif
            </div>
        </article>
        <aside>
            <h3>{{ __('More notices') }}</h3>
            <div class="notice-list">@foreach ($more as $m)@include('site.partials.notice-row', ['notice' => $m])@endforeach</div>
        </aside>
    </div>
</section>
@endsection
