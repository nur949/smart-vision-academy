@extends('layouts.site')
@section('title', __('Question papers'))

@section('content')
<section class="pub-banner qb-banner">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Papers') }}</span></nav>
        <h1>{{ __('Question papers') }}</h1>
        <p>{{ __('Browse real exam papers by category, institution, post, subject and year.') }}</p>
    </div>
</section>

<section class="tl-body qb-body qb-papers">
    <div class="container">
        <div class="tl-tools">
            <form class="tl-search" method="GET" role="search">
                @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                {!! icon('search') !!}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search exam title or institution') }}">
            </form>
            <span class="tl-count">{{ __(':count papers', ['count' => num($papers->total())]) }}</span>
            <form method="GET" class="tl-sort">
                @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                <select name="sort" class="select" data-autosubmit>
                    <option value="">{{ __('Newest exam first') }}</option>
                    <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest first') }}</option>
                    <option value="title" @selected(request('sort') === 'title')>{{ __('Title') }}</option>
                </select>
            </form>
        </div>

        <div class="tp-layout">
            <aside class="tp-filters">
                <details open>
                    <summary>{!! icon('filter') !!} {{ __('Filters') }}</summary>
                    <form method="GET" class="tp-filter-form">
                        @foreach (request()->except(['institution', 'post', 'subject', 'year', 'type', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                        @if ($institutions->isNotEmpty())
                        <label class="tp-fld"><span>{{ __('Institution') }}</span>
                            <select name="institution" class="select" data-autosubmit><option value="">{{ __('All institutions') }}</option>@foreach ($institutions as $i)<option value="{{ $i->slug }}" @selected(request('institution') === $i->slug)>{{ $i->short_name ?: $i->label() }}</option>@endforeach</select>
                        </label>@endif
                        @if ($posts->isNotEmpty())
                        <label class="tp-fld"><span>{{ __('Post') }}</span>
                            <select name="post" class="select" data-autosubmit><option value="">{{ __('All posts') }}</option>@foreach ($posts as $p)<option value="{{ $p->slug }}" @selected(request('post') === $p->slug)>{{ $p->label() }}</option>@endforeach</select>
                        </label>@endif
                        @if ($subjects->isNotEmpty())
                        <label class="tp-fld"><span>{{ __('Subject') }}</span>
                            <select name="subject" class="select" data-autosubmit><option value="">{{ __('All subjects') }}</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((string) request('subject') === (string) $s->id)>{{ $s->label() }}</option>@endforeach</select>
                        </label>@endif
                        <label class="tp-fld"><span>{{ __('Year') }}</span>
                            <select name="year" class="select" data-autosubmit><option value="">{{ __('All years') }}</option>@foreach ($years as $y)<option value="{{ $y }}" @selected((string) request('year') === (string) $y)>{{ num($y) }}</option>@endforeach</select>
                        </label>
                        <label class="tp-fld"><span>{{ __('Paper type') }}</span>
                            <select name="type" class="select" data-autosubmit><option value="">{{ __('All types') }}</option>@foreach (\App\Models\Paper::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach</select>
                        </label>
                        @if (request()->hasAny(['category', 'institution', 'post', 'subject', 'year', 'type', 'q']))
                            <a href="{{ route('qb.papers') }}" class="tp-clear">{{ __('Clear filters') }}</a>
                        @endif
                    </form>
                </details>
            </aside>

            <div class="tp-main">
                @forelse ($papers as $paper)
                    <article class="qb-paper-row">
                        <a href="{{ $paper->url() }}" class="qb-paper-row-main">
                            <strong>{{ $paper->label() }}</strong>
                            <div class="qb-row-meta">
                                @if ($paper->institution)<span>{{ $paper->institution->short_name ?: $paper->institution->label() }}</span>@endif
                                @if ($paper->exam_date)<span>{{ local_date($paper->exam_date, 'd M Y') }}</span>@elseif ($paper->year)<span>{{ num($paper->year) }}</span>@endif
                                <span>{{ __($paper->typeLabel()) }}</span>
                                <span>{{ num($paper->questions_count) }} {{ __('questions') }}</span>
                                <span class="qb-origin qb-origin-{{ $paper->origin }}">{{ __($paper->originLabel()) }}</span>
                            </div>
                        </a>
                        <div class="qb-paper-row-act">
                            <a href="{{ $paper->url() }}" class="tbtn tbtn-sm tbtn-red">{!! icon('book-open') !!} {{ __('Read / Solve') }}</a>
                            @if ($paper->hasSource())<a href="{{ route('qb.paper.source', $paper->slug) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('eye') !!} {{ __('Preview') }}</a>@endif
                            @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('download') !!}</a>@endif
                        </div>
                    </article>
                @empty
                    <div class="ll-soon tp-empty">{!! icon('clipboard') !!}<h3>{{ __('No papers match') }}</h3><p><a href="{{ route('qb.papers') }}">{{ __('See all papers') }}</a></p></div>
                @endforelse
                {{ $papers->links() }}
            </div>
        </div>
    </div>
</section>
@endsection
