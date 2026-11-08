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
            <div class="res-engage" id="res-engage">
                <span class="qb-eng-stat">{!! icon('clock') !!} {{ __('Added') }} {{ local_date($resource->created_at, 'd M Y') }}</span>
                <span class="qb-eng-stat">{!! icon('eye') !!} {{ num($resource->view_count) }} <small>{{ __('views') }}</small></span>
                @if ($resource->download_count)<span class="qb-eng-stat">{!! icon('download') !!} {{ num($resource->download_count) }} <small>{{ __('downloads') }}</small></span>@endif
                @if (! $error)
                    @auth
                        <form method="POST" action="{{ route('resources.like', $resource->slug) }}" class="qb-eng-form">@csrf
                            <button type="submit" class="qb-eng-btn {{ $likedByMe ? 'is-on' : '' }}" aria-pressed="{{ $likedByMe ? 'true' : 'false' }}" aria-label="{{ $likedByMe ? __('Remove like') : __('Like this resource') }}">{!! icon('heart') !!} <span>{{ num($resource->like_count) }}</span></button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="qb-eng-btn" aria-label="{{ __('Log in to like') }}">{!! icon('heart') !!} <span>{{ num($resource->like_count) }}</span></a>
                    @endauth
                    <a href="#res-comments" class="qb-eng-btn" aria-label="{{ __('Comments') }}">{!! icon('message') !!} <span>{{ num($resource->comment_count) }}</span></a>
                @endif
                @include('site.partials.fav-button', ['item' => $resource, 'favClass' => 'fav-slot-inline'])
                <span class="qb-eng-share">{{ __('Share:') }}
                    <a href="https://wa.me/?text={{ urlencode($resource->title.' '.$resource->url()) }}" target="_blank" rel="noopener">WhatsApp</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($resource->url()) }}" target="_blank" rel="noopener">Facebook</a>
                </span>
            </div>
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
                    <div class="pdf-frame pdf-frame-v mb-3">@include('site.partials.pdf-viewer', ['src' => route('resources.file', $resource->slug), 'download' => $resource->allow_download ? route('resources.file', [$resource->slug, 'download' => 1]) : null, 'title' => $resource->title])</div>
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

                <section class="qb-comments" id="res-comments">
                    <h2>{{ __('Comments') }} <small>{{ num($resource->comment_count) }}</small></h2>
                    @auth
                        <form method="POST" action="{{ route('resources.comment', $resource->slug) }}" class="qb-comment-form">@csrf
                            <label for="res-comment-body" class="sr-only">{{ __('Comment') }}</label>
                            <textarea id="res-comment-body" name="body" rows="3" maxlength="1000" required placeholder="{{ __('Write a comment...') }}">{{ old('body') }}</textarea>
                            @error('body')<p class="qb-comment-error" role="alert">{{ $message }}</p>@enderror
                            <button type="submit" class="btn btn-primary">{!! icon('send') !!} {{ __('Post comment') }}</button>
                        </form>
                    @else
                        <p class="qb-comment-login"><a href="{{ route('login') }}">{{ __('Log in') }}</a> {{ __('to join the discussion.') }}</p>
                    @endauth
                    <div class="qb-comment-list">
                        @forelse ($comments as $c)
                            <div class="qb-comment">
                                <span class="qb-cm-av">@if ($c->user?->avatar)<img src="{{ media($c->user->avatar) }}" alt="">@else{{ initials($c->user?->name ?? '?') }}@endif</span>
                                <div class="qb-cm-body">
                                    <div class="qb-cm-head"><strong>{{ $c->user?->name ?? __('User') }}</strong><small>{{ local_date($c->created_at, 'd M Y, h:i A') }}</small></div>
                                    <p>{{ $c->body }}</p>
                                    @auth
                                        @if (auth()->id() === $c->user_id || auth()->user()->isStaff())
                                            <form method="POST" action="{{ route('resources.comment.delete', [$resource->slug, $c->id]) }}" class="qb-cm-del">@csrf @method('DELETE')<button type="submit">{!! icon('trash') !!} {{ __('Delete') }}</button></form>
                                        @endif
                                    @endauth
                                </div>
                            </div>
                        @empty
                            <p class="qb-comment-empty">{{ __('No comments yet. Be the first to comment.') }}</p>
                        @endforelse
                    </div>
                </section>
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
