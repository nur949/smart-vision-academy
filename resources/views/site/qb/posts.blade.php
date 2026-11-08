@extends('layouts.qb')
@section('title', __('Post-wise question bank'))
@section('description', __('Nursing job exam questions grouped by post: Senior Staff Nurse, Midwife and other recruitment posts.'))
@section('robots', 'index, follow')

@section('dash')
@include('site.qb.partials.tabs', ['active' => 'posts'])
<div class="qx-head"><div><h1>{{ __('All post-wise question banks') }}</h1><p>{{ __('Questions and practice arranged by post') }}</p></div></div>
@forelse ($posts->groupBy('group')->sortBy(fn ($l, $g) => array_search($g, array_keys(\App\Models\QbPost::GROUPS))) as $group => $list)
    <h2 class="qx-section">{{ __(\App\Models\QbPost::GROUPS[$group] ?? $group) }}</h2>
    <div class="qx-grid qx-wide">
        @foreach ($list as $p)
            <a href="{{ route('qb.post', $p->slug) }}" class="qx-ocard">
                <span class="qx-ohead"><strong>{{ $p->label() }}</strong></span>
                @if ($p->first_year)<span class="qx-years">{{ $p->first_year === $p->last_year ? __('Papers from :y', ['y' => num($p->first_year)]) : __('Papers from :a to :b', ['a' => num($p->first_year), 'b' => num($p->last_year)]) }}</span>@endif
                <span class="qx-stats">
                    <span>{{ __('Exams') }}: <b>{{ num($p->papers_count) }}</b></span>
                    @if ($p->mcq_count)<span>MCQ: <b>{{ num($p->mcq_count) }}</b></span>@endif
                    @if ($p->cq_count)<span>{{ __('CQ') }}: <b>{{ num($p->cq_count) }}</b></span>@endif
                    <span class="qx-go">{!! icon('play-circle') !!} {{ __('Practice') }}</span>
                </span>
            </a>
        @endforeach
    </div>
@empty
    <div class="qx-empty">{!! icon('briefcase') !!}<p>{{ __('No posts yet') }}</p></div>
@endforelse
@endsection
