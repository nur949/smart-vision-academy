@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Nursing mnemonics library'))
@section('description', __('Searchable nursing mnemonics for signs and symptoms, drugs, assessments and emergencies, with what each letter stands for.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), 'Mnemonics' => null], 'title' => '*Mnemonics*', 'text' => 'Memory tricks nurses actually use on the ward and in exams.'])
<section class="page-body"><div class="container">
    <form method="GET" action="{{ route('tools.study.mnemonics') }}" class="ts-search" role="search">
        {!! icon('search') !!}
        <input type="search" name="q" value="{{ $q }}" class="input" maxlength="80" placeholder="{{ __('Search: shock, insulin, stroke, APGAR') }}" aria-label="{{ __('Search mnemonics') }}">
        @if ($subjectId)<input type="hidden" name="subject" value="{{ $subjectId }}">@endif
        <button class="btn btn-primary">{{ __('Search') }}</button>
    </form>

    @if ($subjects->count())
        <div class="blog-bar">
            <a href="{{ route('tools.study.mnemonics', array_filter(['q' => $q])) }}" class="{{ $subjectId ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach ($subjects as $s)<a href="{{ route('tools.study.mnemonics', array_filter(['q' => $q, 'subject' => $s->id])) }}" class="{{ $subjectId === (int) $s->id ? 'active' : '' }}">{{ $s->label() }}</a>@endforeach
        </div>
    @endif

    <div class="ts-mnemonics">
        @forelse ($items as $m)
            <article class="ts-mn">
                <div class="ts-mn-word" aria-hidden="true">{{ $m->mnemonic }}</div>
                <div class="ts-mn-body">
                    <h2>{{ $m->title }} <span class="sr-only">({{ $m->mnemonic }})</span></h2>
                    <ul>
                        @foreach ($m->lines() as $line)
                            @php [$letter, $meaning] = str_contains($line, ' - ') ? explode(' - ', $line, 2) : [null, $line]; @endphp
                            <li>@if ($letter)<b>{{ $letter }}</b>@endif<span>{{ $meaning }}</span></li>
                        @endforeach
                    </ul>
                    @if ($m->subject || $m->tagList())
                        <p class="ts-mn-tags">
                            @if ($m->subject)<span>{{ $m->subject->label() }}</span>@endif
                            @foreach ($m->tagList() as $tag)<a href="{{ route('tools.study.mnemonics', ['q' => $tag]) }}">{{ $tag }}</a>@endforeach
                        </p>
                    @endif
                </div>
            </article>
        @empty
            <div class="empty">{!! icon('search') !!}<h3>{{ $q !== '' ? __('No mnemonic matches ":q"', ['q' => $q]) : __('No mnemonics yet') }}</h3>@if ($q !== '')<p><a href="{{ route('tools.study.mnemonics') }}">{{ __('Show all mnemonics') }}</a></p>@endif</div>
        @endforelse
    </div>
    {{ $items->links() }}
</div></section>
@endsection
