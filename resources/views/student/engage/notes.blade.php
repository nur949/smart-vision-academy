@extends('layouts.student')
@section('title', __('My notes'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-engage.css') }}?v={{ filemtime(public_path('assets/site/mod-engage.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ __(':n notes and bookmarks', ['n' => num($total)]) }}</small>
        <h1>{{ __('My notes') }}</h1>
    </div>
    @if ($total)
        <div class="ld-head-actions"><a href="{{ route('student.notes.print', array_filter(['q' => $q, 'type' => $type])) }}" target="_blank" rel="noopener" class="tbtn tbtn-ghostdark">{!! icon('printer') !!} {{ __('Print or save as PDF') }}</a></div>
    @endif
</div>

<form method="GET" action="{{ route('student.notes') }}" class="eg-search" role="search">
    <label class="eg-sr" for="nq">{{ __('Search notes') }}</label>
    <input id="nq" type="search" name="q" value="{{ $q }}" class="input" placeholder="{{ __('Search notes or lesson titles') }}" maxlength="100">
    <label class="eg-sr" for="nt">{{ __('Type') }}</label>
    <select id="nt" name="type" class="select">
        <option value="">{{ __('Notes and bookmarks') }}</option>
        @foreach (\App\Models\LessonNote::TYPES as $k => $l)<option value="{{ $k }}" @selected($type === $k)>{{ __($l) }}</option>@endforeach
    </select>
    <button class="tbtn tbtn-red">{!! icon('search') !!} {{ __('Search') }}</button>
</form>

@forelse ($grouped as $courseTitle => $lessons)
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ $courseTitle }}</h2></div>
        @foreach ($lessons as $lessonNotes)
            @php $l = $lessonNotes->first()->lesson; @endphp
            <div class="eg-lesson">
                <h3><a href="{{ route('student.lessons.show', $l->id) }}#my-notes">{{ $l->title }}</a> <small class="eg-muted">{{ $l->module?->title }}</small></h3>
                <ul>
                    @foreach ($lessonNotes as $n)
                        <li>
                            <span class="t">{{ $n->timeLabel() ? num($n->timeLabel()) : '-' }}</span>
                            <div><p>{{ $n->body ?: __('Bookmark') }}</p>@if ($n->type === 'bookmark' && $n->body)<small class="eg-muted">{{ __('Bookmark') }}</small>@endif</div>
                            <form method="POST" action="{{ route('student.notes.destroy', $n) }}">@csrf @method('DELETE')<button class="eg-del" aria-label="{{ __('Delete') }}">{!! icon('trash') !!}</button></form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>
@empty
    <div class="lc-block ll-soon">{!! icon('pen') !!}<h3>{{ $q !== '' ? __('No notes match your search') : __('No notes yet') }}</h3><p>{{ __('Open a lesson video and save notes or bookmarks with the time. They will all appear here.') }}</p><a href="{{ route('student.courses') }}" class="tbtn tbtn-red mt-2">{{ __('My courses') }}</a></div>
@endforelse
@endsection
