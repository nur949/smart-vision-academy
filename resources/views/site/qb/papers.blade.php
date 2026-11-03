@extends('layouts.student')
@section('title', $category?->label() ?? $post?->label() ?? __('PDF question papers'))
@section('description', __('Browse real exam papers by category, institution, post, subject and year.'))
@section('robots', 'index, follow')

@php
    $keep = fn (array $set) => request()->fullUrlWithQuery($set + ['page' => null]);
    $moreKeys = ['institution', 'post', 'programme', 'ayear', 'session', 'stage', 'year', 'type', 'date_from', 'date_to'];
    $sideRows = collect($groups)->filter(fn ($rows, $g) => ! $sideGroup || $g === $sideGroup);
@endphp

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'papers'])

<div id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="qx-head">
        <div>
            <h1>{{ $category?->label() ?? $post?->label() ?? __('PDF question papers') }}</h1>
            <p>
                <a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>
                @if ($parentCategory) / <a href="{{ $keep(['category' => $parentCategory->slug]) }}">{{ $parentCategory->label() }}</a>@endif
                / {{ __('PDF question papers') }}
            </p>
        </div>
        <span class="qx-count">{{ __(':n papers', ['n' => num($papers->total())]) }}</span>
    </div>

    <nav class="qx-cats" aria-label="{{ __('Category') }}">
        @foreach (\App\Models\QbCategory::GROUPS as $g => $label)
            @if (($groupCounts[$g] ?? 0) > 0)
                <a href="{{ route('qb.papers', ['group' => $g]) }}" class="{{ $sideGroup === $g ? 'active' : '' }}">{!! icon('book-open') !!} {{ \App\Models\QbCategory::groupLabel($g) }} <b>{{ num($groupCounts[$g]) }}</b>@if ($sideGroup === $g){!! icon('check') !!}@endif</a>
            @endif
        @endforeach
    </nav>

    <form method="GET" action="{{ route('qb.papers') }}" class="qx-tools" x-data="qxAutoSubmit" @change="submit">
        @foreach (request()->except(['q', 'within', 'sort', 'page']) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
        <label class="qx-tools-q">{!! icon('search') !!}<input type="search" name="q" value="{{ request('q') }}" placeholder="{{ __('Search here') }}" aria-label="{{ __('Search papers') }}" data-live></label>
        <select name="within" class="qx-select" aria-label="{{ __('Date filter') }}">
            <option value="">{{ __('Date filter') }}</option>
            @foreach (['1m' => __('Last month'), '6m' => __('Last 6 months'), '1y' => __('Last year'), '3y' => __('Last 3 years')] as $k => $l)<option value="{{ $k }}" @selected(request('within') === $k)>{{ $l }}</option>@endforeach
        </select>
        <select name="sort" class="qx-select" aria-label="{{ __('Sort papers') }}">
            <option value="">{{ __('Newest') }}</option>
            <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest first') }}</option>
            <option value="title" @selected(request('sort') === 'title')>{{ __('Title') }}</option>
        </select>
        @if (count(request()->except('page')))<a href="{{ route('qb.papers') }}" class="qx-reset">{{ __('Reset') }}</a>@endif
    </form>

    <div class="qx-cat-layout">
        <aside class="qx-side" x-data="dropdown" :class="openClass">
            <button type="button" class="qx-ftoggle" @click="toggle" :aria-expanded="expanded">{{ __('Filter') }} {!! icon('sliders') !!}</button>
            <div class="qx-side-in">
                @if ($sideRows->isNotEmpty())
                    <section class="qx-sbox" x-data="qxListFilter">
                        <h2>{{ __('Select category') }}</h2>
                        <input type="search" class="qx-fsearch" x-model="q" @input="apply" placeholder="{{ __('Filter category') }}" aria-label="{{ __('Filter category') }}">
                        <ul class="qx-slist">
                            @foreach ($sideRows as $g => $rows)
                                @foreach ($rows as [$cat, $depth])
                                    <li data-item><a href="{{ $keep(['category' => $cat->slug, 'group' => null]) }}" class="{{ $depth ? 'is-child' : '' }} {{ $category?->id === $cat->id ? 'active' : '' }}"><span>{{ $cat->label() }}</span>@if ($category?->id === $cat->id){!! icon('check') !!}@else<em>{{ num($cat->papers_total) }}</em>@endif</a></li>
                                @endforeach
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($subjects->isNotEmpty())
                    <section class="qx-sbox" x-data="qxListFilter">
                        <h2>{{ __('Select subject') }}</h2>
                        <input type="search" class="qx-fsearch" x-model="q" @input="apply" placeholder="{{ __('Filter subject') }}" aria-label="{{ __('Filter subject') }}">
                        <ul class="qx-slist">
                            @foreach ($subjects as $s)
                                @php $on = (string) request('subject') === (string) $s->id; @endphp
                                <li data-item><a href="{{ $keep(['subject' => $on ? null : $s->id]) }}" class="{{ $on ? 'active' : '' }}"><span>{{ $s->label() }}</span>@if ($on){!! icon('check') !!}@endif</a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="qx-sbox">
                    <h2>{{ __('More filters') }}@if ($activeFilters) <b class="qx-badge">{{ num($activeFilters) }}</b>@endif</h2>
                    <form method="GET" action="{{ route('qb.papers') }}" class="qx-more" x-data="qxAutoSubmit" @change="submit">
                        @foreach (request()->except(array_merge($moreKeys, ['page'])) as $k => $v)@if (is_string($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                        @if ($institutions->isNotEmpty())
                            <select name="institution" class="qx-select" aria-label="{{ __('Institution') }}"><option value="">{{ __('All institutions') }}</option>@foreach ($institutions as $i)<option value="{{ $i->slug }}" @selected(request('institution') === $i->slug)>{{ $i->short_name ?: $i->label() }}</option>@endforeach</select>
                        @endif
                        @if ($posts->isNotEmpty())
                            <select name="post" class="qx-select" aria-label="{{ __('Post') }}"><option value="">{{ __('All posts') }}</option>@foreach ($posts as $p)<option value="{{ $p->slug }}" @selected(request('post') === $p->slug)>{{ $p->label() }}</option>@endforeach</select>
                        @endif
                        @if ($programmes->isNotEmpty())
                            <select name="programme" class="qx-select" aria-label="{{ __('Programme') }}"><option value="">{{ __('All programmes') }}</option>@foreach ($programmes as $pr)<option value="{{ $pr->id }}" @selected((string) request('programme') === (string) $pr->id)>{{ $pr->short_name ?: $pr->name }}</option>@endforeach</select>
                        @endif
                        @if ($academicYears->isNotEmpty())
                            <select name="ayear" class="qx-select" aria-label="{{ __('Year / semester') }}"><option value="">{{ __('Year / semester') }}</option>@foreach ($academicYears as $ay)<option value="{{ $ay->id }}" @selected((string) request('ayear') === (string) $ay->id)>{{ __($ay->name) }}</option>@endforeach</select>
                        @endif
                        @if ($sessions->isNotEmpty())
                            <select name="session" class="qx-select" aria-label="{{ __('Session') }}"><option value="">{{ __('All sessions') }}</option>@foreach ($sessions as $se)<option value="{{ $se }}" @selected(request('session') === $se)>{{ $se }}</option>@endforeach</select>
                        @endif
                        @if ($stages->isNotEmpty())
                            <select name="stage" class="qx-select" aria-label="{{ __('Stage') }}"><option value="">{{ __('All stages') }}</option>@foreach ($stages as $st)<option value="{{ $st }}" @selected(request('stage') === $st)>{{ __(\App\Models\Paper::STAGES[$st]) }}</option>@endforeach</select>
                        @endif
                        <select name="year" class="qx-select" aria-label="{{ __('Exam year') }}"><option value="">{{ __('All years') }}</option>@foreach ($years as $y)<option value="{{ $y }}" @selected((string) request('year') === (string) $y)>{{ num($y) }}</option>@endforeach</select>
                        <select name="type" class="qx-select" aria-label="{{ __('Paper type') }}"><option value="">{{ __('All types') }}</option>@foreach (\App\Models\Paper::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ __($l) }}</option>@endforeach</select>
                        <label class="qx-date"><span>{{ __('From') }}</span><input type="date" name="date_from" class="qx-select" value="{{ request('date_from') }}"></label>
                        <label class="qx-date"><span>{{ __('To') }}</span><input type="date" name="date_to" class="qx-select" value="{{ request('date_to') }}"></label>
                    </form>
                </section>
            </div>
        </aside>

        <div class="qx-cat-main">
            @if ($children->isNotEmpty())
                <nav class="qx-pills qx-mb" aria-label="{{ __('Inside :name', ['name' => $category->label()]) }}">
                    @foreach ($children as $child)<a href="{{ $keep(['category' => $child->slug]) }}">{{ $child->label() }} <b>{{ num($child->papers_total) }}</b></a>@endforeach
                </nav>
            @endif
            @if ($stageCounts->isNotEmpty())
                <nav class="qx-pills qx-mb" aria-label="{{ __('Stage') }}">
                    <a href="{{ $keep(['stage' => null]) }}" class="{{ request('stage') ? '' : 'active' }}">{{ __('All stages') }}</a>
                    @foreach ($stageCounts as $stage => $n)<a href="{{ $keep(['stage' => $stage]) }}" class="{{ request('stage') === $stage ? 'active' : '' }}">{{ __(\App\Models\Paper::STAGES[$stage]) }} <b>{{ num($n) }}</b></a>@endforeach
                </nav>
            @endif
            @if ($postSummary && $postSummary['rows']->isNotEmpty())
                <div class="qx-summary">
                    <h2>{{ __(':post papers by institution and year', ['post' => $post->label()]) }}</h2>
                    <div class="qx-scroll">
                        <table>
                            <thead><tr><th scope="col">{{ __('Institution') }}</th>@foreach ($postSummary['years'] as $y)<th scope="col" class="num">{{ num($y) }}</th>@endforeach<th scope="col" class="num">{{ __('Total') }}</th></tr></thead>
                            <tbody>
                                @foreach ($postSummary['rows'] as $row)
                                    <tr>
                                        <th scope="row">@if ($row['institution'])<a href="{{ $keep(['institution' => $row['institution']->slug, 'year' => null]) }}">{{ $row['institution']->short_name ?: $row['institution']->label() }}</a>@else{{ __('Other') }}@endif</th>
                                        @foreach ($postSummary['years'] as $y)
                                            @php $n = $row['years'][$y] ?? 0; @endphp
                                            <td class="num">@if ($n && $row['institution'])<a href="{{ $keep(['institution' => $row['institution']->slug, 'year' => $y]) }}">{{ num($n) }}</a>@else{{ num($n) }}@endif</td>
                                        @endforeach
                                        <td class="num"><b>{{ num($row['total']) }}</b></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($papers->isEmpty())
                <div class="qx-empty">{!! icon('clipboard') !!}<p>{{ __('No papers match') }}</p><a href="{{ route('qb.papers') }}" class="btn btn-outline">{{ __('See all papers') }}</a></div>
            @else
                <div class="qx-table" role="table" aria-label="{{ __('Question papers') }}">
                    <div class="qx-tr qx-th" role="row">
                        <span role="columnheader">#</span><span role="columnheader">{{ __('Exam name') }}</span><span role="columnheader">{{ __('Exam date') }}</span><span role="columnheader" class="qx-act-h">{{ __('Action') }}</span>
                    </div>
                    @foreach ($papers as $paper)
                        <div class="qx-tr" role="row">
                            <span role="cell" class="qx-no">{{ num($papers->firstItem() + $loop->index) }}</span>
                            <span role="cell" class="qx-name">
                                <a href="{{ $paper->url() }}">{{ $paper->label() }}</a>
                                <span class="qx-tags">
                                    @foreach ($paper->categories->take(2) as $c)<em>{{ $c->label() }}</em>@endforeach
                                    @if ($paper->stageLabel())<em>{{ __($paper->stageLabel()) }}</em>@endif
                                    @if ($line = $paper->institutionLine(true))<i>{{ $line }}</i>@endif
                                    <i>{{ trans_choice(':n question|:n questions', (int) $paper->questions_count, ['n' => num($paper->questions_count)]) }}</i>
                                    @if ($paper->access !== 'public')<em class="qx-lock">{{ __(\App\Models\Paper::ACCESS[$paper->access]) }}</em>@endif
                                </span>
                            </span>
                            <span role="cell" class="qx-date-c">{{ $paper->exam_date ? local_date($paper->exam_date) : ($paper->year ? num($paper->year) : '-') }}</span>
                            <span role="cell" class="qx-acts">
                                <a href="{{ $paper->url() }}">{!! icon('file-text') !!} {{ __('Solve') }}</a>
                                @if ($paper->hasSource())<a href="{{ route('qb.paper.source', $paper->slug) }}" target="_blank" rel="noopener">{!! icon('eye') !!} {{ __('Preview') }}</a>@endif
                                @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}">{!! icon('download') !!} {{ __('Download') }} ({{ num($paper->download_count) }})</a>@endif
                            </span>
                        </div>
                    @endforeach
                </div>
                <div class="qx-pager">{{ $papers->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
