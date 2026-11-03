@extends('layouts.student')
@section('title', $lesson->title)

@php
    $u = auth()->user();
    $embed = $lesson->embedUrl();
    $isYoutube = $embed && str_contains($embed, 'youtube');
    $isPdf = $lesson->file && str_ends_with(strtolower($lesson->file), '.pdf');
    $isImg = $lesson->file && preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $lesson->file);
    $wm = (string) setting('lms_watermark', '1') === '1';
    $block = (string) setting('lms_block_copy', '1') === '1';
    $isDone = in_array($lesson->id, $progress, true);
    $materials = $lesson->materials;
    $flat = $modules->flatMap->lessons;
@endphp

@section('dash')
<div class="ll-head">
    <a href="{{ route('student.courses.show', $enrollment) }}" class="lc-back">{!! icon('arrow-left') !!} {{ $enrollment->course->label() }}</a>
    <div class="ll-head-row">
        <div>
            <small class="lc-l-no">{{ $lesson->module->subject?->name ? $lesson->module->subject->name.' · ' : '' }}{{ $lesson->module->title }}@if ($number) · {{ __('Lecture no-:n', ['n' => num(str_pad($number, 2, '0', STR_PAD_LEFT))]) }}@endif</small>
            <h1>{{ $lesson->title }}</h1>
        </div>
        <form method="POST" action="{{ route('student.lessons.complete', $lesson) }}">
            @csrf
            @if ($isDone)<input type="hidden" name="undo" value="1"><button class="tbtn ll-done">{!! icon('check-circle') !!} {{ __('Completed') }}</button>@else<button class="tbtn tbtn-green">{!! icon('check') !!} {{ __('Mark as complete') }}</button>@endif
        </form>
    </div>
</div>

<div class="ll-layout">
    <div class="ll-main {{ $block ? 'no-copy' : '' }}">
        @if ($lesson->type === 'live')
            <div class="ll-livebox">
                <span class="lc-live-ic">{!! icon('live') !!}</span>
                <div>
                    <strong>{{ __('Live class') }}</strong>
                    <span>{{ $lesson->live_at ? local_date($lesson->live_at, 'l, d M Y, h:i A') : __('Time will be announced.') }}</span>
                </div>
                @if ($lesson->live_url && (! $lesson->live_at || $lesson->live_at->copy()->subMinutes(30)->isPast()))
                    <a href="{{ $lesson->live_url }}" target="_blank" rel="noopener" class="tbtn tbtn-red">{!! icon('video') !!} {{ __('Join live class') }}</a>
                @elseif ($lesson->live_url)
                    <span class="ll-note">{{ __('The join link opens 30 minutes before class.') }}</span>
                @endif
            </div>
        @endif

        @if ($embed)
            <div class="ll-player" @if ($isYoutube) x-data="lessonPlayer" data-save="{{ route('student.lessons.position', $lesson) }}" data-resume="{{ $resumeAt }}" @endif>
                <div class="player">
                    <iframe src="{{ $embed }}" title="{{ $lesson->title }}" allowfullscreen allow="encrypted-media; picture-in-picture" x-ref="frame"></iframe>
                    @if ($wm)<span class="watermark">{{ $u->name }} · {{ $u->phone ?: $u->email }}</span>@endif
                </div>
                @if ($isYoutube)
                    <div class="ll-controls">
                        <div class="ll-speed" role="group" aria-label="{{ __('Playback speed') }}">
                            <span>{{ __('Speed') }}</span>
                            @foreach ([0.75, 1, 1.25, 1.5, 2] as $s)
                                <button type="button" data-rate="{{ $s }}" @click="setRate" class="{{ $s == 1 ? 'active' : '' }}">{{ num($s) }}x</button>
                            @endforeach
                        </div>
                        <button type="button" class="ll-resume" x-show="canResume" @click="resume">{!! icon('play') !!} {{ __('Resume from :t', ['t' => num(gmdate($resumeAt >= 3600 ? 'H:i:s' : 'i:s', $resumeAt))]) }}</button>
                    </div>
                @endif
            </div>
        @endif

        @includeIf('student.engage.partials.lesson-notes', ['lesson' => $lesson])

        @if ($lesson->file || $materials->isNotEmpty())
            <section class="lc-block">
                <div class="lc-block-head"><h2>{{ __('Lecture materials') }}</h2></div>
                <div class="ll-mats">
                    @if ($lesson->file)
                        <div class="ll-mat">
                            <span class="ll-mat-ic m-pdf">{!! icon('file-text') !!}</span>
                            <strong>{{ __('Lecture sheet') }}</strong>
                            <a href="{{ route('student.lessons.file', $lesson) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Open') }}</a>
                            @if ($lesson->allow_download)<a href="{{ route('student.lessons.file', [$lesson, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="{{ __('Download') }}">{!! icon('download') !!}</a><button type="button" class="tbtn tbtn-sm tbtn-ghostdark" data-offline-save data-url="{{ route('student.lessons.file', $lesson) }}" data-title="{{ $lesson->title }}" aria-label="{{ __('Save offline') }}" title="{{ __('Save offline') }}">{!! icon('cloud') !!}</button>@endif
                        </div>
                    @endif
                    @foreach ($materials as $mat)
                        <div class="ll-mat">
                            <span class="ll-mat-ic {{ $mat->file ? 'm-doc' : 'm-link' }}">{!! icon($mat->file ? 'file-text' : 'link') !!}</span>
                            <strong>{{ $mat->title }}</strong>
                            <a href="{{ route('student.materials.show', $mat) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Open') }}</a>
                            @if ($mat->file && $mat->allow_download)<a href="{{ route('student.materials.show', [$mat, 'download' => 1]) }}" class="tbtn tbtn-sm tbtn-ghostdark" aria-label="{{ __('Download') }}">{!! icon('download') !!}</a><button type="button" class="tbtn tbtn-sm tbtn-ghostdark" data-offline-save data-url="{{ route('student.materials.show', $mat) }}" data-title="{{ $mat->title }}" aria-label="{{ __('Save offline') }}" title="{{ __('Save offline') }}">{!! icon('cloud') !!}</button>@endif
                        </div>
                    @endforeach
                </div>
                @if ($isPdf && ! $embed)
                    <div class="pdf-frame pdf-frame-v mt-2">
                        @include('site.partials.pdf-viewer', ['src' => route('student.lessons.file', $lesson), 'download' => $lesson->allow_download ? route('student.lessons.file', [$lesson, 'download' => 1]) : null, 'title' => $lesson->title])
                        @if ($wm)<span class="watermark" style="color:rgba(15,42,68,.18)">{{ $u->name }} · {{ $u->phone }}</span>@endif
                    </div>
                @elseif ($isImg)
                    <img src="{{ route('student.lessons.file', $lesson) }}" alt="{{ $lesson->title }}" style="border-radius:12px;margin-top:12px">
                @endif
            </section>
        @endif

        @if ($lesson->exam)
            <div class="ll-quiz">
                <span class="ll-mat-ic">{!! icon('clipboard-check') !!}</span>
                <div><strong>{{ $lesson->exam->title }}</strong><small>{{ __(':n min', ['n' => num($lesson->exam->duration_minutes)]) }} · {{ __('Test yourself on this lecture') }}</small></div>
                <a href="{{ route('exams.show', $lesson->exam->slug) }}" class="tbtn tbtn-red">{!! icon('timer') !!} {{ __('Start quiz') }}</a>
            </div>
        @endif

        @if ($lesson->body)<section class="lc-block"><div class="prose">{!! $lesson->body !!}</div></section>@endif

        @include('student.community.lesson-chat', ['lesson' => $lesson])

        @if (! $embed && ! $lesson->file && $materials->isEmpty() && ! $lesson->body && ! $lesson->exam && $lesson->type !== 'live')
            <div class="lc-block ll-soon">{!! icon($lesson->typeIcon()) !!}<h3>{{ __('Content coming soon') }}</h3><p>{{ __('Your instructor has not uploaded this lesson yet. You will see it here as soon as it is published.') }}</p></div>
        @endif

        <div class="ll-nav">
            @if ($prev)<a href="{{ route('student.lessons.show', $prev) }}" class="tbtn tbtn-ghostdark">{!! icon('arrow-left') !!} {{ __('Previous') }}</a>@else<span></span>@endif
            @if ($next)<a href="{{ route('student.lessons.show', $next) }}" class="tbtn tbtn-red">{{ __('Next') }} {!! icon('arrow-right') !!}</a>@endif
        </div>
    </div>

    <aside class="ll-list">
        <div class="ll-list-head"><strong>{{ __('Course content') }}</strong><small>{{ __(':done of :total lessons', ['done' => num(count($progress)), 'total' => num($flat->count())]) }}</small></div>
        <div class="ll-list-body">
            @foreach ($modules as $m)
                <div class="ll-mod">{{ $m->title }}</div>
                @foreach ($m->lessons as $l)
                    @php $d = in_array($l->id, $progress, true); @endphp
                    <a href="{{ route('student.lessons.show', $l) }}" class="{{ $l->id === $lesson->id ? 'current' : '' }} {{ $d ? 'done' : '' }}">{!! icon($d ? 'check-circle' : $l->typeIcon()) !!} <span>{{ $l->title }}</span></a>
                @endforeach
            @endforeach
        </div>
    </aside>
</div>
@endsection
