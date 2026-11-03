@extends('layouts.student')
@section('title', __('Question Bank and Practice'))
@section('description', __('Past question papers, fast practice and mock tests for nursing admission, jobs, academic and licensing exams.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'hub'])
@php
    $checked = fn (string $key, $value) => in_array((string) $value, array_map('strval', (array) request($key, [])), true);
    $hasFilter = collect(['type', 'inst', 'post', 'year', 'progress', 'q'])->contains(fn ($k) => request()->filled($k));
@endphp

<div id="list-region" x-data="ajaxRegion" :class="busyClass">
    <div class="qx-head">
        <div>
            <h1>{{ __('Previous years exam question bank') }}</h1>
            <p>{{ __('Original questions and solutions from past nursing exams') }}</p>
        </div>
        <span class="qx-count">{{ __(':n papers', ['n' => num($papers->total())]) }}</span>
    </div>

    @if ($spotlight->isNotEmpty() && ! $hasFilter)
        <div class="qx-spot">
            @foreach ($spotlight as $cat)
                <a href="{{ route('qb.papers', ['category' => $cat->slug]) }}">
                    <span><strong>{{ $cat->label() }}</strong><small>{{ trans_choice(':n paper|:n papers', (int) $cat->papers_total, ['n' => num($cat->papers_total)]) }}</small></span>
                    {!! icon('arrow-right') !!}
                </a>
            @endforeach
        </div>
    @endif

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
