@extends('layouts.site')
@section('title', __('Question Bank and Practice'))
@section('description', __('Past question papers, fast practice and mock tests for nursing admission, jobs, academic and licensing exams.'))

@section('content')
<section class="pub-banner qb-banner">
    <div class="container">
        <h1>{{ __('Question Bank and Practice') }}</h1>
        <p>{{ __('Real exam papers, typed solutions, fast practice and mock tests for every nursing exam.') }}</p>
        <div class="qb-hub-stats">
            <div><b>{{ num($stats['papers']) }}</b><small>{{ __('papers') }}</small></div>
            <div><b>{{ num($stats['questions']) }}</b><small>{{ __('questions') }}</small></div>
            <div><b>{{ num($stats['institutions']) }}</b><small>{{ __('institutions') }}</small></div>
            <div><b>{{ num($stats['tests']) }}</b><small>{{ __('model tests') }}</small></div>
        </div>
    </div>
</section>

<section class="tl-body qb-body">
    <div class="container">
        @if ($spotlight->isNotEmpty())
            <div class="qb-spot">
                @foreach ($spotlight as $spot)
                    @php $cat = $spot['category']; @endphp
                    <article class="qb-spot-card {{ $cat->slug === 'jobs-govt-midwife' ? 'is-midwife' : '' }}">
                        <h2><a href="{{ route('qb.papers', ['category' => $cat->slug]) }}">{{ $cat->label() }}</a></h2>
                        <p>{{ trans_choice(':n paper|:n papers', (int) $cat->papers_total, ['n' => num($cat->papers_total)]) }}@if ($spot['institutions']->isNotEmpty()) · {{ $spot['institutions']->implode(', ') }}@endif @if ($spot['from']) · {{ $spot['from'] === $spot['to'] ? num($spot['from']) : __(':from to :to', ['from' => num($spot['from']), 'to' => num($spot['to'])]) }}@endif</p>
                        <div class="qb-spot-links">
                            <a href="{{ route('qb.papers', ['category' => $cat->slug]) }}" class="tbtn tbtn-sm tbtn-red">{!! icon('clipboard') !!} {{ __('All papers') }}</a>
                            @foreach ($spot['posts'] as $p)<a href="{{ route('qb.papers', ['post' => $p->slug]) }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('briefcase') !!} {{ $p->label() }}</a>@endforeach
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        <div class="qb-hub-tiles">
            <a href="{{ route('qb.papers') }}" class="qb-tile t-a">{!! icon('clipboard') !!}<strong>{{ __('All papers') }}</strong><small>{{ __('Browse and solve past papers') }}</small></a>
            <a href="{{ route('qb.institutions') }}" class="qb-tile t-b">{!! icon('building') !!}<strong>{{ __('By institution') }}</strong><small>{{ __('BPSC, DGNM, councils, colleges') }}</small></a>
            <a href="{{ route('qb.posts') }}" class="qb-tile t-c">{!! icon('briefcase') !!}<strong>{{ __('By post') }}</strong><small>{{ __('Nurse, Midwife and more') }}</small></a>
            <a href="{{ route('qb.subjects') }}" class="qb-tile t-d">{!! icon('book-open') !!}<strong>{{ __('By subject') }}</strong><small>{{ __('Topic-wise questions') }}</small></a>
            <a href="{{ route('qb.fast') }}" class="qb-tile t-e">{!! icon('timer') !!}<strong>{{ __('Fast practice') }}</strong><small>{{ __('Answer with instant feedback, no timer') }}</small></a>
            <a href="{{ route('practice.index') }}" class="qb-tile t-c">{!! icon('clipboard-check') !!}<strong>{{ __('Custom mock test') }}</strong><small>{{ __('Pick topics, time and negative marking') }}</small></a>
            <a href="{{ route('exams.index') }}" class="qb-tile t-f">{!! icon('trophy') !!}<strong>{{ __('Model tests') }}</strong><small>{{ __('Prepared and scheduled exams') }}</small></a>
        </div>

        @auth
            <div class="qb-hub-tiles">
                <a href="{{ route('qb.progress') }}" class="qb-tile t-b">{!! icon('bar-chart') !!}<strong>{{ __('My progress') }}</strong><small>{{ __('Reading and accuracy') }}</small></a>
                <a href="{{ route('qb.bookmarks') }}" class="qb-tile t-d">{!! icon('star') !!}<strong>{{ __('Bookmarks') }}</strong><small>{{ __('Saved questions') }}</small></a>
                <a href="{{ route('qb.mistakes') }}" class="qb-tile t-a">{!! icon('refresh') !!}<strong>{{ __('Wrong questions') }}</strong><small>{{ __('Revise what you missed') }}</small></a>
            </div>
        @endauth

        @if (empty($groups) && $featured->isEmpty())
            <div class="ll-soon tp-empty">{!! icon('clipboard') !!}<h3>{{ __('Past papers are being added') }}</h3><p>{{ __('Try fast practice or a model test meanwhile.') }}</p><a href="{{ route('qb.fast') }}" class="tbtn tbtn-red">{{ __('Fast practice') }}</a></div>
        @endif

        @foreach ($groups as $group => $cats)
            <div class="qb-group">
                <h2>{{ \App\Models\QbCategory::groupLabel($group) }}</h2>
                <div class="qb-cat-grid">
                    @foreach ($cats as $cat)
                        @php $kids = $cat->children->filter(fn ($c) => $c->papers_total > 0); @endphp
                        <div class="qb-cat-wrap">
                            <a href="{{ route('qb.papers', ['category' => $cat->slug]) }}"><strong>{{ $cat->label() }}</strong><small>{{ trans_choice(':n paper|:n papers', (int) $cat->papers_total, ['n' => num($cat->papers_total)]) }}</small></a>
                            @if ($kids->isNotEmpty())
                                <div class="qb-cat-kids">@foreach ($kids as $kid)<a href="{{ route('qb.papers', ['category' => $kid->slug]) }}">{{ $kid->label() }}</a>@endforeach</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if ($featured->isNotEmpty())
            <div class="qb-group">
                <h2>{{ __('Featured papers') }}</h2>
                <div class="qb-cat-grid">
                    @foreach ($featured as $paper)
                        <a href="{{ $paper->url() }}" class="qb-cat">
                            <strong>{{ $paper->label() }}</strong>
                            <small>{{ $paper->institutionLine(true) }}@if ($paper->year) · {{ num($paper->year) }}@endif · {{ trans_choice(':n question|:n questions', (int) $paper->questions_count, ['n' => num($paper->questions_count)]) }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</section>
@endsection
