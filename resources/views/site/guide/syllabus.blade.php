@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Syllabus explorer'))
@section('description', __('Every subject in the BNMC and admission syllabus, chapter by chapter and topic by topic, with the number of MCQs to practise for each topic.'))

@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-core.css') }}?v={{ filemtime(public_path('assets/site/mod-core.css')) }}">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Question Bank & Practice' => route('qb.hub'), 'Syllabus explorer' => null], 'title' => 'Syllabus *explorer*', 'text' => 'Subject, chapter, topic, then straight into the MCQs for that topic.'])

<section class="page-body">
    <div class="container">
        <div class="sx-bar">
            @if ($programmes->count() > 1)
                <nav class="blog-bar" aria-label="{{ __('Programme') }}">
                    <a href="{{ route('guide.syllabus') }}" class="{{ $programmeId ? '' : 'active' }}">{{ __('All') }}</a>
                    @foreach ($programmes as $p)<a href="{{ route('guide.syllabus', ['programme' => $p->id]) }}" class="{{ $programmeId === $p->id ? 'active' : '' }}">{{ $p->short_name ?: $p->name }}</a>@endforeach
                </nav>
            @endif
            @if ($syllabusPdf)<a href="{{ route('resources.show', $syllabusPdf->slug) }}" class="btn btn-outline btn-sm">{!! icon('file-text') !!} {{ __('Official syllabus and mark distribution') }}</a>@endif
        </div>

        @forelse ($tree as $row)
            <details class="sx-subject" @if ($loop->first) open @endif>
                <summary>
                    <span class="sx-name">{{ $row['subject']->label() }}</span>
                    <span class="sx-count">{{ __(':n MCQs', ['n' => num($row['total'])]) }}</span>
                    {!! icon('chevron-down', 'icon caret') !!}
                </summary>
                <div class="sx-body">
                    @foreach ($row['chapters'] as $chapter)
                        <div class="sx-chapter">
                            @if ($chapter['title'])<h3>{{ $chapter['title'] }}@if ($chapter['marks'])<small>{{ __(':n marks', ['n' => num($chapter['marks'])]) }}</small>@endif</h3>@endif
                            <ul class="sx-topics">
                                @foreach ($chapter['topics'] as $topic => $n)
                                    <li>
                                        <span class="sx-topic">{{ $topic !== '' ? $topic : __('General') }}</span>
                                        <span class="sx-n">{{ num($n) }}</span>
                                        @if ($n)
                                            <a href="{{ route('qb.fast.run', array_filter(['subject' => $row['subject']->id, 'topic' => $topic !== '' ? $topic : null])) }}" class="sx-go">{{ __('Practise') }} {!! icon('arrow-right') !!}</a>
                                        @else
                                            <span class="sx-soon">{{ __('Questions coming') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach
                    <a href="{{ route('qb.subject', $row['subject']->id) }}" class="sx-all">{{ __('Read every question in this subject') }} {!! icon('arrow-right') !!}</a>
                </div>
            </details>
        @empty
            <div class="empty">{!! icon('book-open') !!}<h3>{{ __('No subjects yet') }}</h3><p>{{ __('Topics appear here as questions are added to the question bank.') }}</p></div>
        @endforelse
    </div>
</section>
@endsection
