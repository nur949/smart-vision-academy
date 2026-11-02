@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $question->title.' | '.__('Doubt forum'))
@section('description', $question->excerpt(155))
@php
    $me = auth()->user();
    $isAsker = $me && $me->id === $question->user_id;
    $person = fn ($u) => ['@type' => 'Person', 'name' => $u?->name ?? 'Former member'];
    $answerLd = fn ($a) => [
        '@type' => 'Answer', 'text' => $a->body, 'dateCreated' => $a->created_at->toIso8601String(),
        'upvoteCount' => (int) $a->votes_count, 'url' => $question->url().'#answer-'.$a->id, 'author' => $person($a->user),
    ];
    $accepted = $answers->firstWhere('id', $question->accepted_answer_id);
    $ld = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'QAPage',
        'mainEntity' => array_filter([
            '@type' => 'Question',
            'name' => $question->title,
            'text' => $question->body,
            'answerCount' => $answers->count(),
            'upvoteCount' => (int) $question->votes_count,
            'dateCreated' => $question->created_at->toIso8601String(),
            'author' => $person($question->user),
            'acceptedAnswer' => $accepted ? $answerLd($accepted) : null,
            'suggestedAnswer' => $answers->where('id', '!=', $question->accepted_answer_id)->take(20)->map($answerLd)->values()->all() ?: null,
        ], fn ($v) => $v !== null),
    ];
@endphp
@push('head')
<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">
@if (! $question->is_hidden)<script type="application/ld+json" nonce="{{ $cspNonce ?? '' }}">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>@endif
@endpush
@if ($question->is_hidden)
@push('robots')<meta name="robots" content="noindex, nofollow">@endpush
@endif
@push('alpine')<script src="{{ asset('assets/site/mod-community.js') }}?v={{ filemtime(public_path('assets/site/mod-community.js')) }}" defer></script>@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Doubt forum' => route('forum.index'), 'Question' => null], 'title' => plain($question->title)])
<section class="page-body"><div class="container">
<div class="cm-forum">
<div class="cm-forum-main">
    @if ($question->is_hidden)<div class="alert alert-error">{{ __('This question is hidden by a moderator. Only staff can see it.') }}</div>@endif

    <article class="cm-post cm-post-q">
        @include('site.community.forum.vote', ['type' => 'question', 'post' => $question])
        <div class="cm-post-body">
            <div class="cm-meta cm-meta-top">
                @if ($question->subject)<a href="{{ route('forum.index', ['subject' => $question->subject_id]) }}" class="cm-tag">{{ $question->subject->label() }}</a>@endif
                <span>{{ __('Asked :date', ['date' => local_date($question->created_at, 'd M Y')]) }}</span>
                <span>{{ __(':n views', ['n' => num($question->views)]) }}</span>
            </div>
            <div class="cm-text">{{ $question->body }}</div>
            @if ($img = media($question->image))
                <a href="{{ $img }}" target="_blank" rel="noopener" class="cm-img"><img src="{{ $img }}" alt="{{ __('Photo attached to the question') }}" loading="lazy"></a>
            @endif
            <div class="cm-post-foot">
                @include('site.community.forum.author', ['user' => $question->user, 'label' => __('asked by')])
                @include('site.community.forum.report', ['answerId' => null])
            </div>
        </div>
    </article>

    <h2 class="cm-answers-h" id="answers">{{ trans_choice(':n answer|:n answers', $answers->count(), ['n' => num($answers->count())]) }}</h2>

    @foreach ($answers as $a)
        @php $isAccepted = $a->id === $question->accepted_answer_id; @endphp
        <article class="cm-post {{ $isAccepted ? 'is-accepted' : '' }}" id="answer-{{ $a->id }}">
            @include('site.community.forum.vote', ['type' => 'answer', 'post' => $a])
            <div class="cm-post-body">
                @if ($isAccepted)<div class="cm-accepted">{!! icon('check-circle') !!} {{ __('Accepted answer') }}</div>@endif
                <div class="cm-text">{{ $a->body }}</div>
                <div class="cm-post-foot">
                    @include('site.community.forum.author', ['user' => $a->user, 'label' => __('answered :date', ['date' => local_date($a->created_at, 'd M Y')])])
                    <div class="cm-post-tools">
                        @if ($isAsker && ! $question->is_hidden)
                            <form method="POST" action="{{ route('forum.accept', [$question->slug, $a->id]) }}">
                                @csrf
                                <button class="btn btn-sm {{ $isAccepted ? 'btn-outline' : 'btn-primary' }}">{!! icon($isAccepted ? 'x' : 'check') !!} {{ $isAccepted ? __('Remove accepted mark') : __('Accept this answer') }}</button>
                            </form>
                        @endif
                        @include('site.community.forum.report', ['answerId' => $a->id])
                    </div>
                </div>
            </div>
        </article>
    @endforeach

    @if ($answers->isEmpty())
        <p class="cm-muted cm-noans">{{ __('No answers yet. If you know it, help a fellow student.') }}</p>
    @endif

    @if (! $question->is_hidden)
        <section class="cm-answer-form" id="answer">
            <h2 class="cm-h3">{{ __('Your answer') }}</h2>
            @auth
                <form method="POST" action="{{ route('forum.answer', $question->slug) }}" class="form-card">
                    @csrf
                    @include('site.partials.errors')
                    <label class="sr-only" for="ans">{{ __('Your answer') }}</label>
                    <textarea class="textarea cm-textarea" id="ans" name="body" rows="6" required minlength="10" maxlength="5000" placeholder="{{ __('Explain the answer and why. Mention the book or guideline if you can.') }}">{{ old('body') }}</textarea>
                    <div class="cm-form-foot">
                        <button class="btn btn-primary">{!! icon('send') !!} {{ __('Post answer') }}</button>
                        <span class="cm-muted small">{{ __('Plain text. Be kind and specific.') }}</span>
                    </div>
                </form>
            @else
                <div class="cm-card cm-login">
                    <p>{{ __('Log in to answer or vote. It takes a minute with your mobile number.') }}</p>
                    <a href="{{ route('login') }}" class="btn btn-primary">{!! icon('log-in') !!} {{ __('Log in') }}</a>
                </div>
            @endauth
        </section>
    @endif
</div>

<aside class="cm-forum-side">
    <a href="{{ route('forum.create') }}" class="btn btn-primary btn-block">{!! icon('edit') !!} {{ __('Ask a question') }}</a>
    @if ($related->isNotEmpty())
        <div class="cm-card">
            <h2 class="cm-h3">{{ __('Related questions') }}</h2>
            <ul class="cm-related">
                @foreach ($related as $r)<li><a href="{{ $r->url() }}"><span class="cm-related-n">{{ num($r->answers_count) }}</span><span>{{ $r->title }}</span></a></li>@endforeach
            </ul>
        </div>
    @endif
</aside>
</div>
</div></section>
@endsection
