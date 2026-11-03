@extends('layouts.site')
@section('title', $paper->label())
@section('description', \Illuminate\Support\Str::limit($paper->source_note ?: $paper->label(), 160))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="qb-paper-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('qb.papers') }}">{{ __('Papers') }}</a>{!! icon('chevron-right') !!}<span>{{ $paper->label() }}</span></nav>
        <h1>{{ $paper->label() }}</h1>
        <div class="qb-paper-meta">
            @if ($paper->stageLabel())<span class="qb-stage qb-stage-{{ $paper->stage }}">{{ __($paper->stageLabel()) }}</span>@endif
            @if ($line = $paper->institutionLine())<span>{!! icon('building') !!} {{ $line }}</span>@endif
            @foreach ($paper->posts as $p)<span>{!! icon('briefcase') !!} {{ $p->label() }}</span>@endforeach
            @if ($paper->exam_date)<span>{!! icon('calendar') !!} {{ local_date($paper->exam_date, 'd M Y') }}</span>@elseif ($paper->year)<span>{!! icon('calendar') !!} {{ num($paper->year) }}</span>@endif
            @if ($paper->session)<span>{!! icon('clock') !!} {{ $paper->session }}</span>@endif
            @if ($paper->programme)<span>{!! icon('book-open') !!} {{ $paper->programme->short_name ?: $paper->programme->name }}@if ($academicYear = $paper->getRelation('year')) · {{ __($academicYear->name) }}@endif</span>@endif
            @if ($paper->subject)<span>{!! icon('bookmark') !!} {{ $paper->subject->label() }}</span>@endif
            <span class="qb-origin qb-origin-{{ $paper->origin }}">{{ __($paper->originLabel()) }}</span>
            <span class="qb-access qb-access-{{ $paper->access }}">{{ __(\App\Models\Paper::ACCESS[$paper->access] ?? 'Free') }}</span>
        </div>
        @if (count($sectionCounts) > 1)
            <ul class="qb-chips" aria-label="{{ __('Subjects in this paper') }}">
                @foreach ($sectionCounts as $name => $n)<li>{{ $name }} <b>{{ num($n) }}</b></li>@endforeach
            </ul>
        @endif
        <div class="qb-paper-stats">
            <div><b>{{ num($paper->questions_count ?? $paper->questions->count()) }}</b><small>{{ __('questions') }}</small></div>
            <div><b>{{ __($paper->typeLabel()) }}</b><small>{{ __('paper type') }}</small></div>
            @if ($paper->original_marks)<div><b>{{ num((float) $paper->original_marks) }}</b><small>{{ __('original marks') }}</small></div>@endif
            @if ($paper->original_minutes)<div><b>{{ num($paper->original_minutes) }}</b><small>{{ __('minutes') }}</small></div>@endif
        </div>

        <div class="qb-engage" id="qb-engage">
            <span class="qb-eng-stat">{!! icon('clock') !!} {{ __('Added') }} {{ local_date($paper->created_at, 'd M Y') }}</span>
            <span class="qb-eng-stat">{!! icon('eye') !!} {{ num($paper->view_count) }} <small>{{ __('views') }}</small></span>
            @if ($paper->download_count)<span class="qb-eng-stat">{!! icon('download') !!} {{ num($paper->download_count) }} <small>{{ __('downloads') }}</small></span>@endif
            @auth
                <form method="POST" action="{{ route('qb.paper.like', $paper->slug) }}" class="qb-eng-form">@csrf
                    <button type="submit" class="qb-eng-btn {{ $likedByMe ? 'is-on' : '' }}" aria-pressed="{{ $likedByMe ? 'true' : 'false' }}" aria-label="{{ $likedByMe ? __('Remove like') : __('Like this paper') }}">{!! icon('heart') !!} <span>{{ num($paper->like_count) }}</span></button>
                </form>
            @else
                <a href="{{ route('login') }}" class="qb-eng-btn" aria-label="{{ __('Log in to like') }}">{!! icon('heart') !!} <span>{{ num($paper->like_count) }}</span></a>
            @endauth
            <a href="#qb-comments" class="qb-eng-btn">{!! icon('message') !!} <span>{{ num($paper->comment_count) }}</span></a>
            <span class="qb-eng-share">{{ __('Share:') }}
                <a href="https://wa.me/?text={{ urlencode($paper->label().' '.$paper->url()) }}" target="_blank" rel="noopener">WhatsApp</a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($paper->url()) }}" target="_blank" rel="noopener">Facebook</a>
            </span>
        </div>
    </div>
</section>

<section class="tl-body qb-body">
    <div class="container qb-paper-grid">
        <div class="qb-paper-main">
            @if ($paper->source_note)<div class="qb-sourcebar">{!! icon('info') !!} {{ $paper->source_note }}</div>@endif

            @if ($errors->any())<div class="qb-alert" role="alert">{!! icon('alert') !!} {{ $errors->first() }}</div>@endif
            @if ($answersHidden)<div class="qb-alert" role="status">{!! icon('info') !!} {{ __('Answers not yet released. You can read the questions now; answers and explanations appear once the paper is released.') }}</div>@endif

            <div class="qb-paper-actions">
                @if ($canRun)
                    <a href="{{ route('qb.paper.intro', $paper->slug) }}" class="tbtn tbtn-red">{!! icon('timer') !!} {{ __('Start exam') }}</a>
                    @unless ($answersHidden)<a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="tbtn tbtn-ghostdark">{!! icon('book-open') !!} {{ __('Practice this paper') }}</a>@endunless
                    <span class="qb-run-note">{{ __('Start exam uses the original timed rules. Practice has no timer and shows each answer as you go.') }}</span>
                @endif
                @if ($paper->hasSource())<a href="{{ route('qb.paper.source', $paper->slug) }}" target="_blank" rel="noopener" class="tbtn tbtn-ghostdark">{!! icon('eye') !!} {{ __('Preview source') }}</a>@endif
                @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}" class="tbtn tbtn-ghostdark">{!! icon('download') !!} {{ __('Download PDF') }}</a>@endif
            </div>

            <div class="qb-readbar" data-qb-read @unless ($answersHidden) data-answers-url="{{ route('qb.answers', ['paper' => $paper->slug]) }}" @endunless>
                <div class="qb-tabs">
                    <button type="button" class="active" data-filter="all">{{ __('All') }}</button>
                    @auth<button type="button" data-filter="unread">{{ __('Unread') }}</button><button type="button" data-filter="read">{{ __('Read') }}</button>@endauth
                </div>
                @unless ($answersHidden)<label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label>@endunless
            </div>

            @foreach ($sections as $section => $items)
                @if ($sections->count() > 1)<h2 class="qb-section">{{ $section }} <small>{{ num($items->count()) }}</small></h2>@endif
                @foreach ($items as $question)
                    @include('site.qb.partials.question', ['question' => $question])
                @endforeach
            @endforeach

            <section class="qb-comments" id="qb-comments">
                <h2>{{ __('Comments') }} <small>{{ num($paper->comment_count) }}</small></h2>
                @auth
                    <form method="POST" action="{{ route('qb.paper.comment', $paper->slug) }}" class="qb-comment-form">@csrf
                        <textarea name="body" rows="3" maxlength="1000" required placeholder="{{ __('Write a comment...') }}"></textarea>
                        <button type="submit" class="tbtn tbtn-red">{!! icon('send') !!} {{ __('Post comment') }}</button>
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
                                        <form method="POST" action="{{ route('qb.paper.comment.delete', [$paper->slug, $c->id]) }}" class="qb-cm-del">@csrf @method('DELETE')<button type="submit">{!! icon('trash') !!} {{ __('Delete') }}</button></form>
                                    @endif
                                @endauth
                            </div>
                        </div>
                    @empty
                        <p class="qb-comment-empty">{{ __('No comments yet. Be the first to comment.') }}</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="qb-paper-side">
            @if ($paper->hasSource())
                <div class="qb-side-card qb-pdf-card" x-data="qbPdf">
                    <h3>{{ __('Original paper') }}</h3>
                    <button type="button" class="tbtn tbtn-ghostdark qb-pdf-toggle" @click="toggle" :aria-expanded="expanded" aria-controls="qb-pdf-panel">{!! icon('file-text') !!} <span x-show="closed">{{ __('View original paper') }}</span><span x-show="open" style="display: none">{{ __('Hide original paper') }}</span></button>
                    <div class="qb-pdfwrap qb-pdfwrap-v" id="qb-pdf-panel" :class="panelClass">@include('site.partials.pdf-viewer', ['src' => route('qb.paper.source', $paper->slug), 'download' => $paper->canDownload() ? route('qb.paper.source', [$paper->slug, 'download' => 1]) : null, 'title' => __('Source paper')])</div>
                </div>
            @endif
            @if ($related->isNotEmpty())
                <div class="qb-side-card">
                    <h3>{{ __('Related papers') }}</h3>
                    @foreach ($related as $r)
                        <a href="{{ $r->url() }}" class="qb-related"><strong>{{ $r->label() }}</strong><small>{{ $r->institution?->label() }}@if ($r->year) · {{ num($r->year) }}@endif · {{ trans_choice(':n question|:n questions', (int) $r->questions_count, ['n' => num($r->questions_count)]) }}</small></a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>

@include('site.qb.partials.report-modal')
@endsection

@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
