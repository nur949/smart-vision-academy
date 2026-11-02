@extends('layouts.student')
@section('title', $course->label())

@php
    $allLessons = $modules->flatMap->lessons;
    $modsDone = $modules->filter(fn ($m) => $m->lessons->isNotEmpty() && $m->lessons->every(fn ($l) => $progress[$l->id]->completed_at ?? null))->count();
    $taken = $myAttempts->flatten()->where('status', '!=', 'in_progress');
    $marked = $taken->where('status', 'marked');
    $today = $live->filter(fn ($l) => $l->live_at->copy()->tz('Asia/Dhaka')->isToday())->first();
@endphp

@section('dash')
<div class="lc-head">
    <div class="lc-head-main">
        <a href="{{ route('student.courses') }}" class="lc-back">{!! icon('arrow-left') !!} {{ __('My courses') }}</a>
        <h1>{{ $course->label() }}</h1>
        <div class="lc-sub">{{ $enrollment->batch?->name ?? __('All batches') }} · {{ __('Access until :date', ['date' => $enrollment->access_ends_at ? local_date($enrollment->access_ends_at, 'd M Y') : __('course end')]) }}</div>
        <div class="lc-bar"><span style="width:{{ $percent }}%"></span></div>
        <div class="lc-sub"><b>{{ num($percent) }}%</b> {{ __('complete') }} · {{ __(':done of :total lessons', ['done' => num($done), 'total' => num($allLessons->count())]) }}</div>
    </div>
    <div class="lc-head-actions">
        @if ($next)<a href="{{ route('student.lessons.show', $next) }}" class="tbtn tbtn-red">{!! icon('play') !!} {{ $done ? __('Continue') : __('Start learning') }}</a>@endif
        @if (Route::has('student.course-certificate') && $courseCert = \App\Models\CourseCertificate::where('enrollment_id', $enrollment->id)->first())<a href="{{ route('student.course-certificate', $courseCert) }}" class="tbtn tbtn-green">{!! icon('printer') !!} {{ __('Certificate') }}</a>@endif
    </div>
</div>

@include('student.community.group-links', ['enrollment' => $enrollment])

@if ($today)
    <div class="lc-live">
        <span class="lc-live-ic">{!! icon('live') !!}</span>
        <div class="lc-live-t">
            <small>{{ __("Today's live class") }}</small>
            <strong>{{ $today->title }}</strong>
            <span>{{ local_date($today->live_at, 'h:i A') }}</span>
        </div>
        <a href="{{ route('student.lessons.show', $today) }}" class="tbtn tbtn-red">{{ __('Join class') }}</a>
    </div>
@endif

<div class="lc-stats">
    <div><small>{{ __('Chapters completed') }}</small><strong>{{ num($modsDone) }} / {{ num($modules->count()) }}</strong></div>
    <div><small>{{ __('Lectures viewed') }}</small><strong>{{ num($progress->whereNotNull('viewed_at')->count()) }}</strong></div>
    <div><small>{{ __('Exams taken') }}</small><strong>{{ num($taken->count()) }} / {{ num($exams->count()) }}</strong></div>
    <div><small>{{ __('Average score') }}</small><strong>{{ $marked->count() ? num(round($marked->avg('percentage'), 1)).'%' : '-' }}</strong></div>
</div>

@include('student.partials.announcements', ['announcements' => \App\Models\CourseAnnouncement::forEnrollment($enrollment)])

<section class="lc-block">
    <div class="lc-block-head"><h2>{{ __('Course content') }}</h2>@if ($enrollment->batch?->schedule)<span class="lc-chip">{!! icon('calendar') !!} {{ $enrollment->batch->schedule }}</span>@endif</div>
    @if ($modules->isEmpty())
        <p class="lc-empty">{{ __('Lessons will appear here when your instructor publishes them.') }}</p>
    @else
        @php $bySubject = $modules->groupBy(fn ($m) => $m->subject?->label() ?? __('General')); @endphp
        @foreach ($bySubject as $subjectName => $subModules)
        @php $subLectures = $subModules->flatMap->lessons->whereIn('type', ['video', 'live'])->count(); @endphp
        <div class="lc-subject">
            <div class="lc-subject-head"><h3>{{ $subjectName }}</h3><span>{{ __(':n lectures', ['n' => num($subLectures)]) }}</span></div>
            <div class="lc-acc">
            @foreach ($subModules as $m)
                @php $mDone = $m->lessons->filter(fn ($l) => $progress[$l->id]->completed_at ?? null)->count(); $mTotal = $m->lessons->count(); @endphp
                <details @if ($m->lessons->contains(fn ($l) => $next && $l->id === $next->id) || ($loop->parent->first && $loop->first && ! $next)) open @endif>
                    <summary>
                        <span class="lc-acc-ic">{!! icon($mTotal && $mDone === $mTotal ? 'check-circle' : 'book-open') !!}</span>
                        <span class="lc-acc-t"><strong>{{ $m->title }}</strong><small>{{ __(':done of :total done', ['done' => num($mDone), 'total' => num($mTotal)]) }}</small></span>
                        {!! icon('chevron-down', 'icon caret') !!}
                    </summary>
                    <div class="lc-lectures">
                        @forelse ($m->lessons as $l)
                            @php
                                $isDone = (bool) ($progress[$l->id]->completed_at ?? null);
                                $no = $numbers[$l->id] ?? null;
                                $hasVideo = $l->video_url || $l->type === 'live';
                                $mat = $l->materials_count + ($l->file ? 1 : 0);
                            @endphp
                            <a href="{{ route('student.lessons.show', $l) }}" class="lc-lecture {{ $isDone ? 'done' : '' }}">
                                <span class="lc-l-ic">{!! icon($isDone ? 'check' : $l->typeIcon()) !!}</span>
                                <span class="lc-l-body">
                                    @if ($no)<small class="lc-l-no">{{ __('Lecture no-:n', ['n' => num(str_pad($no, 2, '0', STR_PAD_LEFT))]) }}</small>@else<small class="lc-l-no">{{ __($l->typeLabel()) }}</small>@endif
                                    <strong>{{ $l->title }}</strong>
                                    <span class="lc-l-chips">
                                        @if ($hasVideo)<span class="c-video">{!! icon($l->type === 'live' ? 'live' : 'play-circle') !!} {{ $l->type === 'live' ? __('Live class') : __('Video') }}</span>@endif
                                        @if ($mat)<span class="c-mat">{!! icon('file-text') !!} {{ __('Material') }}@if ($mat > 1) {{ num($mat) }}@endif</span>@endif
                                        @if ($l->exam_id)<span class="c-quiz">{!! icon('clipboard-check') !!} {{ __('Quiz') }}</span>@endif
                                        @if ($l->type === 'live' && $l->live_at)<span>{!! icon('calendar') !!} {{ local_date($l->live_at, 'd M, h:i A') }}</span>@elseif ($l->duration_minutes)<span>{!! icon('clock') !!} {{ __(':n min', ['n' => num($l->duration_minutes)]) }}</span>@endif
                                    </span>
                                </span>
                                {!! icon('chevron-right', 'icon lc-l-go') !!}
                            </a>
                        @empty
                            <p class="lc-empty">{{ __('No lessons published yet.') }}</p>
                        @endforelse
                    </div>
                </details>
            @endforeach
            </div>
        </div>
        @endforeach
    @endif
</section>

<div class="lc-two">
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Course exams') }}</h2></div>
        @forelse ($exams as $x)
            @php $mine = $myAttempts->get($x->id, collect())->where('status', '!=', 'in_progress')->sortByDesc('id')->first(); @endphp
            <div class="lc-row">
                <span class="lc-row-n"><b>{{ num($x->questions_count) }}</b><small>{{ __('Qs') }}</small></span>
                <div class="lc-row-t"><strong>{{ $x->title }}</strong><small>{{ __(':n min', ['n' => num($x->duration_minutes)]) }}@if ($mine) · {{ $mine->resultVisible() ? __('Scored :m', ['m' => num((float) $mine->final_marks)]) : __('Submitted') }}@endif</small></div>
                <a href="{{ $mine ? route('exams.result', $mine->attempt_code) : route('exams.show', $x->slug) }}" class="tbtn tbtn-sm {{ $mine ? 'tbtn-ghostdark' : 'tbtn-green' }}">{{ $mine ? __('Result') : __('Start') }}</a>
            </div>
        @empty
            <p class="lc-empty">{{ __('No exams yet.') }}</p>
        @endforelse
    </section>
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Notices') }}</h2></div>
        @forelse ($notices as $n)
            <div class="lc-notice">
                <small>{{ __($n->categoryLabel()) }} · {{ local_date($n->publishedAt(), 'd M Y') }}</small>
                <strong>{{ $n->title }}</strong>
                @if ($n->body)<p>{{ \Illuminate\Support\Str::limit(strip_tags($n->body), 200) }}</p>@endif
                @if ($n->attachment)<a href="{{ media($n->attachment) }}" target="_blank" rel="noopener">{!! icon('download') !!} {{ __('Attachment') }}</a>@endif
            </div>
        @empty
            <p class="lc-empty">{{ __('No notices for this course.') }}</p>
        @endforelse
    </section>
</div>

@if ($resources->isNotEmpty())
    <section class="lc-block">
        <div class="lc-block-head"><h2>{{ __('Course resources') }}</h2></div>
        <div class="res-grid" style="grid-template-columns:repeat(auto-fill,minmax(240px,1fr))">@foreach ($resources as $r)@include('site.partials.resource-card', ['resource' => $r])@endforeach</div>
    </section>
@endif

@if ($discussions)
    <section class="lc-block" id="discussion">
        <div class="lc-block-head"><h2>{{ __('Batch discussion') }}</h2></div>
        <form method="POST" action="{{ route('student.discussion.post', $enrollment) }}" class="mb-2">
            @csrf
            <textarea name="body" class="textarea" rows="3" style="min-height:80px" placeholder="{{ __('Ask a question or share something with your batch') }}" required maxlength="3000"></textarea>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:.6rem;gap:1rem"><span class="small muted">{{ __('Be respectful. Moderators can hide posts.') }}</span><button class="tbtn tbtn-red tbtn-sm">{!! icon('send') !!} {{ __('Post') }}</button></div>
        </form>
        @forelse ($discussions as $d)
            <div class="discussion-item">
                <div class="head"><strong>{{ $d->user->name }}</strong>@if ($d->user->isStaff())<span class="staff-tag">{{ __('Team') }}</span>@endif @if ($d->is_pinned)<span class="tag tag-dark">{{ __('Pinned') }}</span>@endif <span class="small muted">{{ num($d->created_at->diffForHumans()) }}</span>@unless ($d->is_approved)<span class="tag tag-orange">{{ __('Waiting for approval') }}</span>@endunless</div>
                <div style="white-space:pre-line">{{ $d->body }}</div>
                @if ($d->replies->isNotEmpty())
                    <div class="replies">
                        @foreach ($d->replies as $r)<div class="discussion-item" style="padding:.6rem 0"><div class="head"><strong>{{ $r->user->name }}</strong>@if ($r->user->isStaff())<span class="staff-tag">{{ __('Team') }}</span>@endif <span class="small muted">{{ num($r->created_at->diffForHumans()) }}</span></div><div style="white-space:pre-line">{{ $r->body }}</div></div>@endforeach
                    </div>
                @endif
                <details class="mt-1"><summary class="small" style="cursor:pointer;color:var(--t-red, #E5383B);font-weight:700">{{ __('Reply') }}</summary>
                    <form method="POST" action="{{ route('student.discussion.post', $enrollment) }}" class="mt-1">@csrf<input type="hidden" name="parent_id" value="{{ $d->id }}"><textarea name="body" class="textarea" rows="2" style="min-height:60px" required></textarea><button class="tbtn tbtn-ghostdark tbtn-sm mt-1">{{ __('Reply') }}</button></form>
                </details>
            </div>
        @empty
            <p class="lc-empty">{{ __('No posts yet. Start the conversation.') }}</p>
        @endforelse
        {{ $discussions->fragment('discussion')->links() }}
    </section>
@endif
@endsection
