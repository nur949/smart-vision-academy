@extends('layouts.site')
@section('title', $category?->label() ?? $post?->label() ?? __('Question papers'))

@php
    $filterKeys = ['category', 'institution', 'post', 'programme', 'ayear', 'session', 'subject', 'stage', 'year', 'type', 'date_from', 'date_to', 'page'];
    $nbsp = "\u{00A0}\u{00A0}\u{00A0}";
@endphp

@section('content')
<section class="pub-banner qb-banner">
    <div class="container">
        <nav class="tl-crumbs light" aria-label="{{ __('Breadcrumb') }}">
            <a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}
            @if ($category || $post)<a href="{{ route('qb.papers') }}">{{ __('Papers') }}</a>@else<span>{{ __('Papers') }}</span>@endif
            @if ($parentCategory){!! icon('chevron-right') !!}<a href="{{ request()->fullUrlWithQuery(['category' => $parentCategory->slug, 'page' => null]) }}">{{ $parentCategory->label() }}</a>@endif
            @if ($category){!! icon('chevron-right') !!}<span>{{ $category->label() }}</span>@elseif ($post){!! icon('chevron-right') !!}<span>{{ $post->label() }}</span>@endif
        </nav>
        <h1>{{ $category?->label() ?? $post?->label() ?? __('Question papers') }}</h1>
        <p>{{ __('Browse real exam papers by category, institution, post, subject and year.') }}</p>
    </div>
</section>

<section class="tl-body qb-body qb-papers">
    <div class="container">
        @if ($children->isNotEmpty())
            <div class="qb-children">
                <h2 class="qb-sub-h">{{ __('Inside :name', ['name' => $category->label()]) }}</h2>
                <div class="qb-cat-grid">
                    @foreach ($children as $child)
                        <a href="{{ request()->fullUrlWithQuery(['category' => $child->slug, 'page' => null]) }}" class="qb-cat">
                            <strong>{{ $child->label() }}</strong>
                            <small>{{ trans_choice(':n paper|:n papers', (int) $child->papers_total, ['n' => num($child->papers_total)]) }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($stageCounts->isNotEmpty())
            <nav class="qb-stages" aria-label="{{ __('Stage') }}">
                <a href="{{ request()->fullUrlWithQuery(['stage' => null, 'page' => null]) }}" class="{{ request('stage') ? '' : 'is-on' }}" @if (! request('stage')) aria-current="true" @endif>{{ __('All stages') }}</a>
                @foreach ($stageCounts as $stage => $n)
                    <a href="{{ request()->fullUrlWithQuery(['stage' => $stage, 'page' => null]) }}" class="{{ request('stage') === $stage ? 'is-on' : '' }}" @if (request('stage') === $stage) aria-current="true" @endif>{{ __(\App\Models\Paper::STAGES[$stage]) }} <b>{{ num($n) }}</b></a>
                @endforeach
            </nav>
        @endif

        @if ($postSummary && $postSummary['rows']->isNotEmpty())
            <div class="qb-summary">
                <h2 class="qb-sub-h">{{ __(':post papers by institution and year', ['post' => $post->label()]) }}</h2>
                <div class="qb-summary-scroll">
                    <table class="qb-summary-table">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Institution') }}</th>
                                @foreach ($postSummary['years'] as $y)<th scope="col" class="num">{{ num($y) }}</th>@endforeach
                                <th scope="col" class="num">{{ __('Total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($postSummary['rows'] as $row)
                                <tr>
                                    <th scope="row">
                                        @if ($row['institution'])<a href="{{ request()->fullUrlWithQuery(['institution' => $row['institution']->slug, 'year' => null, 'page' => null]) }}">{{ $row['institution']->short_name ?: $row['institution']->label() }}</a>@else{{ __('Other') }}@endif
                                    </th>
                                    @foreach ($postSummary['years'] as $y)
                                        @php $n = $row['years'][$y] ?? 0; @endphp
                                        <td class="num">@if ($n && $row['institution'])<a href="{{ request()->fullUrlWithQuery(['institution' => $row['institution']->slug, 'year' => $y, 'page' => null]) }}">{{ num($n) }}</a>@elseif ($n){{ num($n) }}@else<span class="qb-zero">0</span>@endif</td>
                                    @endforeach
                                    <td class="num"><b>{{ num($row['total']) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div x-data="qbFilters" @keydown.escape.window="hide">
            <div class="tl-tools">
                <form class="tl-search" method="GET" role="search" @submit="clean">
                    @foreach (request()->except(['q', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                    <label for="qb-search" class="sr-only">{{ __('Search papers') }}</label>{!! icon('search') !!}<input type="search" id="qb-search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search exam title or institution') }}">
                </form>
                <button type="button" class="tbtn tbtn-ghostdark qb-fl-open" data-fl-open @click="show" :aria-expanded="expanded" aria-controls="qb-filter-panel">
                    {!! icon('filter') !!} {{ __('Filters') }}@if ($activeFilters)<b class="qb-fl-count">{{ num($activeFilters) }}</b>@endif
                </button>
                <span class="tl-count">{{ __(':count papers', ['count' => num($papers->total())]) }}</span>
                <form method="GET" class="tl-sort" @submit="clean">
                    @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                    <select name="sort" class="select" data-autosubmit aria-label="{{ __('Sort papers') }}">
                        <option value="">{{ __('Newest exam first') }}</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest first') }}</option>
                        <option value="title" @selected(request('sort') === 'title')>{{ __('Title') }}</option>
                    </select>
                </form>
            </div>

            <div class="tp-layout">
                <div class="qb-fl-overlay" x-show="open" @click="hide" style="display: none"></div>
                <aside class="tp-filters qb-fl" id="qb-filter-panel" :class="panelClass" :role="dialogRole" :aria-modal="dialogModal" aria-labelledby="qb-fl-title" @keydown="trap">
                    <div class="qb-fl-box">
                        <div class="qb-fl-head">
                            <h2 id="qb-fl-title">{!! icon('filter') !!} {{ __('Filters') }}</h2>
                            <button type="button" class="qb-fl-close" data-fl-close @click="hide" aria-label="{{ __('Close filters') }}">{!! icon('x') !!}</button>
                        </div>
                        <form method="GET" class="tp-filter-form" @submit="clean">
                            @foreach (request()->except($filterKeys) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                            @if ($groups)
                            <label class="tp-fld"><span>{{ __('Category') }}</span>
                                <select name="category" class="select" data-autosubmit data-reset="stage">
                                    <option value="">{{ __('All categories') }}</option>
                                    @foreach ($groups as $group => $rows)
                                        <optgroup label="{{ \App\Models\QbCategory::groupLabel($group) }}">
                                            @foreach ($rows as [$cat, $depth])<option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ $depth ? $nbsp : '' }}{{ $cat->label() }} ({{ num($cat->papers_total) }})</option>@endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </label>@endif
                            @if ($stages->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Stage') }}</span>
                                <select name="stage" class="select" data-autosubmit><option value="">{{ __('All stages') }}</option>@foreach ($stages as $s)<option value="{{ $s }}" @selected(request('stage') === $s)>{{ __(\App\Models\Paper::STAGES[$s]) }}</option>@endforeach</select>
                            </label>@endif
                            @if ($institutions->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Institution') }}</span>
                                <select name="institution" class="select" data-autosubmit><option value="">{{ __('All institutions') }}</option>@foreach ($institutions as $i)<option value="{{ $i->slug }}" @selected(request('institution') === $i->slug)>{{ $i->short_name ?: $i->label() }}</option>@endforeach</select>
                            </label>@endif
                            @if ($posts->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Post') }}</span>
                                <select name="post" class="select" data-autosubmit><option value="">{{ __('All posts') }}</option>@foreach ($posts as $p)<option value="{{ $p->slug }}" @selected(request('post') === $p->slug)>{{ $p->label() }}</option>@endforeach</select>
                            </label>@endif
                            @if ($programmes->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Programme') }}</span>
                                <select name="programme" class="select" data-autosubmit data-reset="ayear,session"><option value="">{{ __('All programmes') }}</option>@foreach ($programmes as $pr)<option value="{{ $pr->id }}" @selected((string) request('programme') === (string) $pr->id)>{{ $pr->short_name ?: $pr->name }}</option>@endforeach</select>
                            </label>@endif
                            @if ($academicYears->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Year / semester') }}</span>
                                <select name="ayear" class="select" data-autosubmit><option value="">{{ __('All') }}</option>@foreach ($academicYears as $ay)<option value="{{ $ay->id }}" @selected((string) request('ayear') === (string) $ay->id)>{{ __($ay->name) }}</option>@endforeach</select>
                            </label>@endif
                            @if ($sessions->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Session') }}</span>
                                <select name="session" class="select" data-autosubmit><option value="">{{ __('All sessions') }}</option>@foreach ($sessions as $se)<option value="{{ $se }}" @selected(request('session') === $se)>{{ $se }}</option>@endforeach</select>
                            </label>@endif
                            @if ($subjects->isNotEmpty())
                            <label class="tp-fld"><span>{{ __('Subject') }}</span>
                                <select name="subject" class="select" data-autosubmit><option value="">{{ __('All subjects') }}</option>@foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((string) request('subject') === (string) $s->id)>{{ $s->label() }}</option>@endforeach</select>
                            </label>@endif
                            <label class="tp-fld"><span>{{ __('Exam year') }}</span>
                                <select name="year" class="select" data-autosubmit><option value="">{{ __('All years') }}</option>@foreach ($years as $y)<option value="{{ $y }}" @selected((string) request('year') === (string) $y)>{{ num($y) }}</option>@endforeach</select>
                            </label>
                            <label class="tp-fld"><span>{{ __('Paper type') }}</span>
                                <select name="type" class="select" data-autosubmit><option value="">{{ __('All types') }}</option>@foreach (\App\Models\Paper::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach</select>
                            </label>
                            <fieldset class="tp-fld qb-dates">
                                <legend>{{ __('Exam date') }}</legend>
                                <label><span class="sr-only">{{ __('From') }}</span><input type="date" name="date_from" class="input" value="{{ request('date_from') }}"></label>
                                <label><span class="sr-only">{{ __('To') }}</span><input type="date" name="date_to" class="input" value="{{ request('date_to') }}"></label>
                            </fieldset>
                            <button type="submit" class="tbtn tbtn-red qb-fl-apply">{{ __('Show papers') }}</button>
                            @if ($activeFilters || request()->filled('q'))
                                <a href="{{ route('qb.papers') }}" class="tp-clear">{{ __('Clear filters') }}</a>
                            @endif
                        </form>
                    </div>
                </aside>

                <div class="tp-main">
                    @forelse ($papers as $paper)
                        @php $academicYear = $paper->getRelation('year'); @endphp
                        <article class="qb-paper-row">
                            <a href="{{ $paper->url() }}" class="qb-paper-row-main">
                                <strong>{{ $paper->label() }}</strong>
                                <div class="qb-row-meta">
                                    @if ($paper->stageLabel())<span class="qb-stage qb-stage-{{ $paper->stage }}">{{ __($paper->stageLabel()) }}</span>@endif
                                    @if ($line = $paper->institutionLine(true))<span>{{ $line }}</span>@endif
                                    @if ($paper->programme)<span>{{ $paper->programme->short_name ?: $paper->programme->name }}@if ($academicYear) · {{ __($academicYear->name) }}@endif</span>@endif
                                    @if ($paper->session)<span>{{ __('Session :s', ['s' => $paper->session]) }}</span>@endif
                                    @if ($paper->exam_date)<span>{{ local_date($paper->exam_date, 'd M Y') }}</span>@elseif ($paper->year)<span>{{ num($paper->year) }}</span>@endif
                                    <span>{{ __($paper->typeLabel()) }}</span>
                                    <span>{{ trans_choice(':n question|:n questions', (int) $paper->questions_count, ['n' => num($paper->questions_count)]) }}</span>
                                    <span class="qb-origin qb-origin-{{ $paper->origin }}">{{ __($paper->originLabel()) }}</span>
                                    <span class="qb-access qb-access-{{ $paper->access }}">{{ __(\App\Models\Paper::ACCESS[$paper->access] ?? 'Free') }}</span>
                                    <span class="qb-row-eng">{!! icon('eye') !!} {{ num($paper->view_count) }}</span>
                                    @if ($paper->like_count)<span class="qb-row-eng">{!! icon('heart') !!} {{ num($paper->like_count) }}</span>@endif
                                    @if ($paper->comment_count)<span class="qb-row-eng">{!! icon('message') !!} {{ num($paper->comment_count) }}</span>@endif
                                </div>
                            </a>
                            <div class="qb-paper-row-act">
                                <a href="{{ $paper->url() }}" class="tbtn tbtn-sm tbtn-red">{!! icon('book-open') !!} {{ __('Read / Solve') }}</a>
                                @if ($paper->hasSource())<a href="{{ route('qb.paper.source', $paper->slug) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('eye') !!} {{ __('Preview') }}</a>@endif
                                @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="{{ __('Download PDF') }}">{!! icon('download') !!} <span>{{ num($paper->download_count) }}</span></a>@endif
                            </div>
                        </article>
                    @empty
                        <div class="ll-soon tp-empty">{!! icon('clipboard') !!}<h3>{{ __('No papers match') }}</h3><p><a href="{{ route('qb.papers') }}">{{ __('See all papers') }}</a></p></div>
                    @endforelse
                    {{ $papers->links() }}
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
