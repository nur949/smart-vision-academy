@extends('layouts.qb')
@section('title', $paper->label())
@section('description', \Illuminate\Support\Str::limit($paper->source_note ?: $paper->label(), 160))
@section('robots', 'noindex')

@php
    $total = $paper->questions->count();
    $readCount = count($reads);
    $progress = $total ? (int) round($readCount / $total * 100) : 0;
    $academicYear = $paper->getRelation('year');
@endphp

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'papers'])

<nav class="qx-crumbs" aria-label="{{ __('Breadcrumb') }}">
    <a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}
    <a href="{{ route('qb.papers') }}">{{ __('PDF question papers') }}</a>
    @if ($cat = $paper->categories->first()){!! icon('chevron-right') !!}<a href="{{ route('qb.papers', ['category' => $cat->slug]) }}">{{ $cat->label() }}</a>@endif
</nav>

<div class="qx-paper">
    <div class="qx-paper-main">
        <header class="qx-phead">
            <h1>{{ $paper->label() }}</h1>
            @if ($paper->title_en && $paper->title_en !== $paper->label())<p class="qx-sub">{{ $paper->title_en }}</p>@endif
            @if ($paper->source_note)<p class="qx-note">{{ $paper->source_note }}</p>@endif
            @if ($paper->exam_date || $paper->year)<p class="qx-pdate">{!! icon('calendar') !!} {{ $paper->exam_date ? local_date($paper->exam_date) : num($paper->year) }}</p>@endif
            <dl class="qx-pfacts">
                <div><dt>{{ __('Questions') }}:</dt><dd>{{ num($total) }}</dd></div>
                @if ($paper->original_marks)<div><dt>{{ __('Full marks') }}:</dt><dd>{{ num((float) $paper->original_marks + 0) }}</dd></div>@endif
                @if ($paper->original_minutes)<div><dt>{{ __('Time') }}:</dt><dd>{{ __(':n minutes', ['n' => num($paper->original_minutes)]) }}</dd></div>@endif
            </dl>
            <div class="qx-pmeta">
                @if ($line = $paper->institutionLine())<span title="{{ __('Institution') }}">{!! icon('building') !!} {{ $line }}</span>@endif
                @foreach ($paper->posts as $p)<span>{!! icon('briefcase') !!} {{ $p->label() }}</span>@endforeach
                @if ($paper->programme)<span>{!! icon('book-open') !!} {{ $paper->programme->short_name ?: $paper->programme->name }}@if ($academicYear) · {{ __($academicYear->name) }}@endif @if ($paper->session) · {{ $paper->session }}@endif</span>@endif
                @if ($paper->stageLabel())<span>{{ __($paper->stageLabel()) }}</span>@endif
                <span>{{ __($paper->originLabel()) }}</span>
                <span>{!! icon('clock') !!} {{ $paper->created_at->diffForHumans() }}</span>
                <span>{!! icon('eye') !!} {{ num($paper->view_count) }}</span>
                <a href="#qb-comments">{!! icon('message') !!} {{ num($paper->comment_count) }}</a>
                @if ($paper->canDownload())<span>{!! icon('download') !!} {{ num($paper->download_count) }}</span>@endif
            </div>
            <div class="qx-pact">
                @if ($paper->hasSource())<a href="#qx-source" class="btn btn-outline">{!! icon('eye') !!} {{ __('View original paper') }}</a>@endif
                @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}" class="btn btn-outline">{!! icon('download') !!} {{ __('Download') }}</a>@endif
                @include('site.partials.fav-button', ['item' => $paper])
                <span class="qx-share">
                    @auth
                        <form method="POST" action="{{ route('qb.paper.like', $paper->slug) }}">@csrf<button type="submit" class="{{ $likedByMe ? 'is-on' : '' }}" aria-pressed="{{ $likedByMe ? 'true' : 'false' }}" aria-label="{{ __('Like this paper') }}">{!! icon('heart') !!} {{ num($paper->like_count) }}</button></form>
                    @endauth
                    <a href="https://wa.me/?text={{ urlencode($paper->label().' '.$paper->url()) }}" target="_blank" rel="noopener" aria-label="WhatsApp">{!! icon('whatsapp') !!}</a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($paper->url()) }}" target="_blank" rel="noopener" aria-label="Facebook">{!! icon('facebook') !!}</a>
                </span>
            </div>
            @if ($canRun)<p class="qx-rule">{{ __('Start Exam uses the original time and rules. Practice has no timer and shows each answer as you go.') }}</p>@endif
            @auth
                <div class="qx-progress" aria-label="{{ __('Reading progress') }}"><span style="width: {{ $progress }}%"></span></div>
                <small class="qx-progress-l">{{ __('Progress: :p% read', ['p' => num($progress)]) }}</small>
            @endauth
        </header>

        @if ($errors->any())<div class="qb-alert" role="alert">{!! icon('alert') !!} {{ $errors->first() }}</div>@endif
        @if ($answersHidden)<div class="qb-alert" role="status">{!! icon('info') !!} {{ __('Answers not yet released. You can read the questions now; answers and explanations appear once the paper is released.') }}</div>@endif

        @if (count($sectionCounts) > 1)
            <nav class="qx-sectabs" data-qx-sections aria-label="{{ __('Subjects in this paper') }}">
                <button type="button" class="active" data-qx-section="">{{ __('All') }}</button>
                @foreach ($sectionCounts as $name => $n)<button type="button" data-qx-section="{{ $name }}">{{ $name }} <b>({{ num($n) }})</b></button>@endforeach
            </nav>
        @endif

        <div class="qx-ptools qb-readbar" data-qb-read @unless ($answersHidden) data-answers-url="{{ route('qb.answers', ['paper' => $paper->slug]) }}" @endunless>
            <div class="qx-ptools-l">
                <div class="qb-tabs">
                    <button type="button" class="active" data-filter="all">{{ __('All') }}</button>
                    @auth<button type="button" data-filter="read">{{ __('Read') }}</button><button type="button" data-filter="unread">{{ __('Unread') }}</button>@endauth
                </div>
                @unless ($answersHidden)<label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label>@endunless
            </div>
            <div class="qx-ptools-r">
                @if ($canRun && ! $answersHidden)<a href="{{ route('qb.fast.run', ['paper' => $paper->slug]) }}" class="qx-pbtn">{!! icon('play-circle') !!} {{ __('Practice') }}</a>@endif
                @includeWhen(view()->exists('site.challenge.partials.button') && Route::has('challenge.create'), 'site.challenge.partials.button', ['paper' => $paper, 'class' => 'qx-pbtn', 'label' => __('Challenge')])
                @if ($canRun)<a href="{{ route('qb.paper.intro', $paper->slug) }}" class="qx-pbtn qx-pbtn-main">{!! icon('timer') !!} {{ __('Start Exam') }}</a>@endif
            </div>
        </div>

        @if ($sections->isEmpty())
            <div class="qx-empty">{!! icon('star') !!}<p>{{ __('No questions match') }}</p><a href="{{ $paper->url() }}" class="btn btn-outline">{{ __('See every question in this paper') }}</a></div>
        @endif
        @foreach ($sections as $section => $items)
            <div class="qx-sec" data-section="{{ $section }}">
                @if ($sections->count() > 1)<h2 class="qx-sec-h">{{ $section }} <small>{{ num($items->count()) }}</small></h2>@endif
                @foreach ($items as $question)
                    @include('site.qb.partials.question', ['question' => $question])
                @endforeach
            </div>
        @endforeach

        <x-qb-related-books :paper="$paper" />

        @if ($paper->hasSource())
            <section class="qx-source" id="qx-source">
                <h2>{{ __('Original paper') }}</h2>
                <div class="qb-pdfwrap">@include('site.partials.pdf-viewer', ['src' => route('qb.paper.source', $paper->slug), 'download' => $paper->canDownload() ? route('qb.paper.source', [$paper->slug, 'download' => 1]) : null, 'title' => __('Source paper')])</div>
            </section>
        @endif

        <section class="qb-comments" id="qb-comments">
            <h2>{{ __('Comments') }} <small>{{ num($paper->comment_count) }}</small></h2>
            @auth
                <form method="POST" action="{{ route('qb.paper.comment', $paper->slug) }}" class="qb-comment-form">@csrf
                    <textarea name="body" rows="3" maxlength="1000" required placeholder="{{ __('Write a comment...') }}" aria-label="{{ __('Comment') }}"></textarea>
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

    <aside class="qx-paper-side">
        @include('site.qb.partials.question-filter', ['shortcuts' => auth()->check() ? [['set' => ['only' => 'bookmarked'], 'label' => __('Bookmarked questions'), 'icon' => 'star', 'on' => $special === 'bookmarked']] : []])
        @if ($related->isNotEmpty())
            <section class="qx-sidecard">
                <h2>{{ $paper->categories->first()?->label() ?? __('Related papers') }}</h2>
                @foreach ($related as $r)<a href="{{ $r->url() }}">{{ $r->label() }}</a>@endforeach
                @if ($cat)<a href="{{ route('qb.papers', ['category' => $cat->slug]) }}" class="qx-side-all">{{ __('All') }} - {{ $cat->label() }}</a>@endif
            </section>
        @endif
        @if ($recent->isNotEmpty())
            <section class="qx-sidecard">
                <h2>{{ __('Recently uploaded') }}</h2>
                @foreach ($recent as $r)<a href="{{ $r->url() }}">{{ $r->label() }}</a>@endforeach
            </section>
        @endif
    </aside>
</div>

@include('site.qb.partials.report-modal')
@endsection

@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
