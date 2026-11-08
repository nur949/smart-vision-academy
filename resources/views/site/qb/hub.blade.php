@extends('layouts.qb')
@section('title', __('Question Bank and Practice'))
@section('description', __('Past question papers, fast practice and mock tests for nursing admission, jobs, academic and licensing exams.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'hub'])
@php
    $checked = fn (string $key, $value) => in_array((string) $value, array_map('strval', (array) request($key, [])), true);
    $hasFilter = collect(['type', 'inst', 'post', 'year', 'progress', 'q'])->contains(fn ($k) => request()->filled($k));
@endphp

@php
    $catLabel = fn (array $c) => is_bn() ? ($c['name_bn'] ?: __($c['name'])) : $c['name'];
    $setters = $overview['setters'];
    $totals = $overview['totals'];
    $browse = $overview['browse'];
    $groupIcons = ['admission' => 'graduation', 'jobs' => 'briefcase', 'academic' => 'book-open', 'licensing' => 'award'];
    $programmeNames = ['post-basic' => __('Post Basic'), 'mph-msn' => __('MSN / MPH')];
    $browseTiles = array_filter([
        Route::has('qb.institutions') ? ['qb.institutions', 'building', __('Institution-wise'), __(':n institutions', ['n' => num($browse['institutions'])])] : null,
        Route::has('qb.posts') ? ['qb.posts', 'users', __('Post-wise'), __(':n posts', ['n' => num($browse['posts'])])] : null,
        Route::has('qb.subjects') ? ['qb.subjects', 'book', __('Subject-wise'), __(':n subjects, :q questions', ['n' => num($browse['subjects']), 'q' => num($browse['subject_questions'])])] : null,
        Route::has('jobprep.index') ? ['jobprep.index', 'target', __('Job Assistant'), __('Recruitment papers by institution and subject')] : null,
        Route::has('guide.syllabus') ? ['guide.syllabus', 'list', __('Syllabus explorer'), $browse['chapters'] ? __(':n chapters, topic by topic', ['n' => num($browse['chapters'])]) : __('Subjects chapter by chapter')] : null,
    ]);
    $practice = array_filter([
        Route::has('exampro.hub') ? ['exampro.hub', 'timer', __('Exam System')] : null,
        Route::has('exampro.daily') ? ['exampro.daily', 'zap', __('Daily 10 MCQ')] : null,
        Route::has('exampro.free') ? ['exampro.free', 'clipboard-check', __('Weekly free model test')] : null,
        Route::has('exampro.scholarship') ? ['exampro.scholarship', 'award', __('Scholarship test')] : null,
        Route::has('engage.leaderboard') ? ['engage.leaderboard', 'trophy', __('Weekly leaderboard')] : null,
        Route::has('tools.index') ? ['tools.index', 'ruler', __('Study Tools')] : null,
    ]);
@endphp

@if ($hasFilter)
    <header class="qh-top qh-top-slim">
        <div>
            <h1>{{ __('Previous years exam question bank') }}</h1>
            <p>{{ __('Original questions and solutions from past nursing exams') }}</p>
        </div>
    </header>
@else
    <header class="qh-top">
        <div>
            <h1>{{ __('Previous years exam question bank') }}</h1>
            <p>{{ __('Original questions and solutions from past nursing exams, by exam group, programme, institution, post and subject.') }}</p>
        </div>
        <dl class="qh-totals">
            <div><dt>{{ __('Papers') }}</dt><dd>{{ num($totals['papers']) }}</dd></div>
            <div><dt>{{ __('MCQ questions') }}</dt><dd>{{ num($totals['mcq']) }}</dd></div>
            <div><dt>{{ __('Written questions') }}</dt><dd>{{ num($totals['cq']) }}</dd></div>
            <div><dt>{{ __('Institutions') }}</dt><dd>{{ num($totals['institutions']) }}</dd></div>
        </dl>
    </header>

    @include('site.qb.partials.group-menu')

    @foreach ($overview['groups'] as $group => $g)
        <section class="qh-group" id="qb-{{ $group }}" aria-labelledby="qb-{{ $group }}-h">
            <div class="qh-ghead">
                <span class="qh-gicon">{!! icon($groupIcons[$group] ?? 'clipboard') !!}</span>
                <div>
                    <h2 id="qb-{{ $group }}-h">{{ \App\Models\QbCategory::groupLabel($group) }}</h2>
                    <p>{{ trans_choice(':n paper|:n papers', $g['papers'], ['n' => num($g['papers'])]) }}@if ($g['mcq']) <span aria-hidden="true">&middot;</span> {{ num($g['mcq']) }} MCQ @endif @if ($g['cq'])<span aria-hidden="true">&middot;</span> {{ num($g['cq']) }} {{ __('Written') }}@endif</p>
                </div>
                @if ($g['papers'])<a href="{{ route('qb.papers', ['group' => $group]) }}" class="qh-all">{{ __('All papers') }} {!! icon('arrow-right') !!}</a>@endif
            </div>
            @php [$filled, $soon] = collect($g['cards'])->partition(fn ($c) => $c['papers'] > 0); @endphp
            @if (! $g['cards'])<p class="qh-gm-none">{{ __('No papers yet') }}</p>@endif
            @if ($filled->isNotEmpty())
                <div class="qh-grid">
                    @foreach ($filled as $cat)
                        @include('site.qb.partials.hub-card', ['s' => $cat, 'title' => $catLabel($cat), 'href' => route('qb.papers', ['category' => $cat['slug']]), 'children' => $cat['children']])
                    @endforeach
                </div>
            @endif
            @include('site.qb.partials.hub-soon', ['items' => $soon->map(fn ($c) => [$catLabel($c), collect($c['children'])->map($catLabel)->implode(', ')])])
        </section>
    @endforeach

    @if ($overview['programmes'])
        <section class="qh-group" id="qb-programmes" aria-labelledby="qb-programmes-h">
            <div class="qh-ghead">
                <span class="qh-gicon">{!! icon('layers') !!}</span>
                <div>
                    <h2 id="qb-programmes-h">{{ __('Programmes') }}</h2>
                    <p>{{ __('Admission and academic papers of one programme') }}</p>
                </div>
            </div>
            @php [$filled, $soon] = collect($overview['programmes'])->partition(fn ($p) => $p['papers'] > 0); @endphp
            @if ($filled->isNotEmpty())
                <div class="qh-grid qh-grid-2">
                    @foreach ($filled as $slug => $prog)
                        @include('site.qb.partials.hub-card', ['s' => $prog, 'title' => $programmeNames[$slug] ?? $slug, 'href' => route('qb.papers', ['programme' => $prog['id']]), 'children' => $prog['cats'] ?? []])
                    @endforeach
                </div>
            @endif
            @include('site.qb.partials.hub-soon', ['items' => $soon->map(fn ($p, $slug) => [$programmeNames[$slug] ?? $slug, ''])])
        </section>
    @endif

    @if ($browseTiles)
        <section class="qh-group" aria-labelledby="qb-browse-h">
            <div class="qh-ghead"><div><h2 id="qb-browse-h">{{ __('Browse by') }}</h2></div></div>
            <div class="qh-tiles">
                @foreach ($browseTiles as [$r, $ic, $label, $line])
                    <a href="{{ route($r) }}" class="qh-tile">
                        <span class="qh-tile-i">{!! icon($ic) !!}</span>
                        <span><strong>{{ $label }}</strong><small>{{ $line }}</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if ($practice)
        <nav class="qh-practice" aria-label="{{ __('Practice and exams') }}">
            <strong>{{ __('Practice and exams') }}</strong>
            <div>
                @foreach ($practice as [$r, $ic, $label])<a href="{{ route($r) }}">{!! icon($ic) !!} {{ $label }}</a>@endforeach
            </div>
        </nav>
    @endif
@endif

<div id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="qx-head qh-listhead">
        <div>
            <h2>{{ __('All papers') }}</h2>
            <p>{{ __('Every paper in one list, newest first. Filter by type, institution, post or year.') }}</p>
        </div>
        <span class="qx-count">{{ __(':n papers', ['n' => num($papers->total())]) }}</span>
    </div>

    <div class="qx-layout">
        <div>
            @if ($papers->isEmpty())
                <div class="qx-empty">{!! icon('search') !!}<p>{{ __('No paper matches these filters.') }}</p><a href="{{ route('qb.hub') }}" class="btn btn-outline">{{ __('Clear filters') }}</a></div>
            @else
                <div class="qx-grid">
                    @foreach ($papers as $paper)@include('site.qb.partials.exam-card')@endforeach
                </div>
                <div class="qx-pager">{{ $papers->links() }}</div>
            @endif
        </div>

        <aside class="qx-filter" x-data="dropdown" :class="openClass">
            <button type="button" class="qx-ftoggle" @click="toggle" :aria-expanded="expanded">{{ __('Filter') }} {!! icon('sliders') !!}</button>
            <form method="GET" action="{{ route('qb.hub') }}" x-data="qxAutoSubmit" @change="submit">
                @if (request('q'))<input type="hidden" name="q" value="{{ request('q') }}">@endif
                <div class="qx-fhead"><strong>{!! icon('sliders') !!} {{ __('Filter') }}</strong>@if ($hasFilter)<a href="{{ route('qb.hub') }}">{{ __('Reset') }}</a>@endif</div>

                <div class="qx-fgroup">
                    <span>{{ __('Question type') }}</span>
                    <div class="qx-chips">
                        @foreach (['' => __('All'), 'mcq' => 'MCQ', 'written' => __('CQ'), 'mixed' => 'MCQ + '.__('CQ')] as $val => $label)
                            <label><input type="radio" name="type" value="{{ $val }}" @checked((string) request('type') === (string) $val)><span>{{ $label }}</span></label>
                        @endforeach
                    </div>
                </div>

                @if ($institutions->isNotEmpty())
                    <div class="qx-fgroup" x-data="qxListFilter">
                        <span>{{ __('Institution') }}</span>
                        <input type="search" class="qx-fsearch" x-model="q" @input="apply" @change.stop placeholder="{{ __('Search institution') }}" aria-label="{{ __('Search institution') }}">
                        <div class="qx-checks">
                            @foreach ($institutions as $i)
                                <label data-item><input type="checkbox" name="inst[]" value="{{ $i->slug }}" @checked($checked('inst', $i->slug))><span>{{ $i->label() }}</span><em>{{ num($i->papers_count) }}</em></label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($posts->isNotEmpty())
                    <div class="qx-fgroup" x-data="qxListFilter">
                        <span>{{ __('Post') }}</span>
                        <input type="search" class="qx-fsearch" x-model="q" @input="apply" @change.stop placeholder="{{ __('Search post') }}" aria-label="{{ __('Search post') }}">
                        <div class="qx-checks">
                            @foreach ($posts as $p)
                                <label data-item><input type="checkbox" name="post[]" value="{{ $p->slug }}" @checked($checked('post', $p->slug))><span>{{ $p->label() }}</span><em>{{ num($p->papers_count) }}</em></label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($years->isNotEmpty())
                    <div class="qx-fgroup">
                        <span>{{ __('Year') }}</span>
                        <div class="qx-checks">
                            @foreach ($years as $y)
                                <label><input type="checkbox" name="year[]" value="{{ $y }}" @checked($checked('year', $y))><span>{{ num($y) }}</span></label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="qx-fgroup">
                    <span>{{ __('Progress and order') }}</span>
                    @auth
                        <select name="progress" class="qx-select" aria-label="{{ __('Progress') }}">
                            <option value="">{{ __('All progress') }}</option>
                            <option value="todo" @selected(request('progress') === 'todo')>{{ __('Not done yet') }}</option>
                            <option value="done" @selected(request('progress') === 'done')>{{ __('Done') }}</option>
                        </select>
                    @endauth
                    <select name="sort" class="qx-select" aria-label="{{ __('Sort') }}">
                        <option value="">{{ __('Newest first') }}</option>
                        <option value="oldest" @selected(request('sort') === 'oldest')>{{ __('Oldest first') }}</option>
                    </select>
                </div>
                <noscript><button class="btn btn-primary btn-block">{{ __('Apply') }}</button></noscript>
            </form>
        </aside>
    </div>
</div>
@endsection
