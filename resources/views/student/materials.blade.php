@extends('layouts.student')
@section('title', __('Materials'))

@section('dash')
<div class="ld-head"><div><small>{{ __('Lecture sheets and downloads') }}</small><h1>{{ __('Materials') }}</h1></div></div>

@forelse ($byCourse as $courseTitle => $lessons)
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ $courseTitle }}</h2></div>
        <div class="ll-mats">
            @foreach ($lessons as $l)
                @if ($l->file)
                    <div class="ll-mat">
                        <span class="ll-mat-ic m-pdf">{!! icon('file-text') !!}</span>
                        <strong>{{ $l->title }}</strong>
                        <a href="{{ route('student.lessons.file', $l) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Open') }}</a>
                        @if ($l->allow_download)<a href="{{ route('student.lessons.file', [$l, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="{{ __('Download') }}">{!! icon('download') !!}</a><button type="button" class="tbtn tbtn-sm tbtn-ghostdark" data-offline-save data-url="{{ route('student.lessons.file', $l) }}" data-title="{{ $l->title }}" aria-label="{{ __('Save offline') }}" title="{{ __('Save offline') }}">{!! icon('cloud') !!}</button>@endif
                    </div>
                @endif
                @foreach ($l->materials as $mat)
                    <div class="ll-mat">
                        <span class="ll-mat-ic {{ $mat->file ? 'm-doc' : 'm-link' }}">{!! icon($mat->file ? 'file-text' : 'link') !!}</span>
                        <strong>{{ $mat->title }}</strong>
                        <a href="{{ route('student.materials.show', $mat) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Open') }}</a>
                        @if ($mat->file && $mat->allow_download)<a href="{{ route('student.materials.show', [$mat, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="{{ __('Download') }}">{!! icon('download') !!}</a><button type="button" class="tbtn tbtn-sm tbtn-ghostdark" data-offline-save data-url="{{ route('student.materials.show', $mat) }}" data-title="{{ $mat->title }}" aria-label="{{ __('Save offline') }}" title="{{ __('Save offline') }}">{!! icon('cloud') !!}</button>@endif
                    </div>
                @endforeach
            @endforeach
        </div>
    </section>
@empty
    <div class="lc-block ll-soon">{!! icon('file-text') !!}<h3>{{ __('No materials yet') }}</h3><p>{{ __('Lecture sheets and downloads from your courses will appear here.') }}</p></div>
@endforelse
@endsection
