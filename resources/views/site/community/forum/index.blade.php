@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $term !== '' ? __('Search: :q', ['q' => $term]).' | '.__('Doubt forum') : __('Doubt forum'))
@section('description', __('Ask nursing, midwifery and licensing exam doubts. Students and teachers of Smart Vision Academy answer.'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@if ($term !== '' || $questions->currentPage() > 1)
@push('robots')<meta name="robots" content="noindex, follow">@endpush
@endif
@push('alpine')<script src="{{ asset('assets/site/mod-community.js') }}?v={{ filemtime(public_path('assets/site/mod-community.js')) }}" defer></script>@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Doubt forum' => null], 'title' => 'Doubt *forum*', 'text' => 'Ask what you could not solve. Vote for answers that helped you.'])
<section class="page-body"><div class="container">
<div class="cm-forum">
    <div class="cm-forum-main">
        <form method="GET" action="{{ route('forum.index') }}" class="cm-search" role="search">
            <label class="sr-only" for="fq">{{ __('Search questions') }}</label>
            <input class="input" type="search" id="fq" name="q" value="{{ $term }}" placeholder="{{ __('Search questions, for example: oxytocin dose') }}" maxlength="100">
            <label class="sr-only" for="fs">{{ __('Subject') }}</label>
            <select class="select" id="fs" name="subject">
                <option value="">{{ __('All subjects') }}</option>
                @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected($subjectId === $s->id)>{{ $s->label() }}</option>@endforeach
            </select>
            @if ($sort !== 'new')<input type="hidden" name="sort" value="{{ $sort }}">@endif
            <button class="btn btn-primary">{!! icon('search') !!} <span>{{ __('Search') }}</span></button>
        </form>

        <div class="cm-tabs" role="tablist" aria-label="{{ __('Sort') }}">
            @foreach (\App\Http\Controllers\Community\ForumController::SORTS as $k => $label)
                <a href="{{ route('forum.index', array_filter(['q' => $term ?: null, 'subject' => $subjectId, 'sort' => $k === 'new' ? null : $k])) }}" class="{{ $sort === $k ? 'active' : '' }}" @if ($sort === $k) aria-current="page" @endif>{{ __($label) }}</a>
            @endforeach
        </div>

        @if ($questions->isEmpty())
            <div class="empty">
                {!! icon('help') !!}
                <h3>{{ $term !== '' || $subjectId ? __('No question matches this search') : __('No questions yet') }}</h3>
                <p>{{ __('Be the first to ask. A clear title and what you already tried get faster answers.') }}</p>
                <a href="{{ route('forum.create') }}" class="btn btn-primary mt-2">{!! icon('edit') !!} {{ __('Ask a question') }}</a>
            </div>
        @else
            <ol class="cm-qlist">
                @foreach ($questions as $q)
                    <li class="cm-q">
                        <div class="cm-q-stats" aria-hidden="true">
                            <span><b>{{ num($q->votes_count) }}</b>{{ __('votes') }}</span>
                            <span class="{{ $q->accepted_answer_id ? 'is-solved' : ($q->answers_count ? 'has-ans' : '') }}"><b>{{ num($q->answers_count) }}</b>{{ __('answers') }}</span>
                        </div>
                        <div class="cm-q-main">
                            <h2><a href="{{ $q->url() }}">{{ $q->title }}</a></h2>
                            <p>{{ $q->excerpt(170) }}</p>
                            <div class="cm-meta">
                                @if ($q->subject)<a href="{{ route('forum.index', ['subject' => $q->subject_id]) }}" class="cm-tag">{{ $q->subject->label() }}</a>@endif
                                @if ($q->accepted_answer_id)<span class="cm-solved">{!! icon('check-circle') !!} {{ __('Solved') }}</span>@endif
                                <span class="cm-by">{{ $q->user?->name ?? __('Former member') }}@if (isset($seniors[$q->user_id]))<span class="cm-senior" title="{{ __(':n accepted answers', ['n' => num($seniors[$q->user_id])]) }}">{{ __('Senior') }}</span>@endif</span>
                                <span>{{ local_date($q->created_at, 'd M Y') }}</span>
                                <span class="sr-only">{{ __(':v votes, :a answers', ['v' => num($q->votes_count), 'a' => num($q->answers_count)]) }}</span>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
            {{ $questions->links() }}
        @endif
    </div>

    <aside class="cm-forum-side">
        <a href="{{ route('forum.create') }}" class="btn btn-primary btn-block">{!! icon('edit') !!} {{ __('Ask a question') }}</a>
        <div class="cm-card">
            <h2 class="cm-h3">{{ __('Before you ask') }}</h2>
            <ul class="cm-rules">
                <li>{{ __('Search first. Your doubt may already have an answer.') }}</li>
                <li>{{ __('Write the full question, with the options if it is an MCQ.') }}</li>
                <li>{{ __('Say what you think the answer is and why.') }}</li>
                <li>{{ __('Do not post leaked exam papers or phone numbers.') }}</li>
            </ul>
        </div>
        <div class="cm-card">
            <h2 class="cm-h3"><span class="cm-senior">{{ __('Senior') }}</span></h2>
            <p class="cm-muted">{{ __('Members with :n or more accepted answers get the Senior badge next to their name.', ['n' => num(\App\Models\ForumAnswer::seniorThreshold())]) }}</p>
        </div>
    </aside>
</div>
</div></section>
@endsection
