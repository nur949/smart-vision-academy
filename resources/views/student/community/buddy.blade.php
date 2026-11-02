@extends('layouts.student')
@section('title', __('Study buddy'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@php
    $me = auth()->user();
    $subjectNames = $subjects->mapWithKeys(fn ($s) => [$s->id => $s->label()]);
    $mySubjects = old('subjects', $profile?->subjects ?? []);
@endphp
@section('dash')
<div class="dash-head">
    <h1>{{ __('Study buddy') }}</h1>
    <p class="muted">{{ __('Find a partner from your batch. Your phone number is shared only after you both agree.') }}</p>
</div>

@if ($enrollments->isEmpty())
    <div class="panel cm-st-empty">
        {!! icon('users') !!}
        <h2>{{ __('Study buddy opens after admission') }}</h2>
        <p class="muted">{{ __('Matching works inside a course or batch, so it needs an approved admission first.') }}</p>
        <a href="{{ route('courses.index') }}" class="tbtn tbtn-red">{{ __('See courses') }}</a>
    </div>
@else
<div class="cm-buddy">
    <div class="cm-buddy-main">
        @if ($incoming->isNotEmpty())
            <section class="panel">
                <div class="panel-head"><h2>{!! icon('bell') !!} {{ __('Requests for you') }}</h2></div>
                @foreach ($incoming as $r)
                    <div class="cm-req">
                        <span class="cm-av">@if ($r->from?->avatar)<img src="{{ media($r->from->avatar) }}" alt="">@else{{ initials($r->from?->name) }}@endif</span>
                        <div class="cm-req-t">
                            <strong>{{ $r->from?->name }}</strong>
                            @if ($r->message)<p>{{ $r->message }}</p>@endif
                            <small class="muted">{{ local_date($r->created_at, 'd M, h:i A') }}</small>
                        </div>
                        <div class="cm-req-act">
                            <form method="POST" action="{{ route('student.buddy.respond', $r) }}">@csrf<input type="hidden" name="action" value="accept"><button class="tbtn tbtn-sm tbtn-green">{!! icon('check') !!} {{ __('Accept') }}</button></form>
                            <form method="POST" action="{{ route('student.buddy.respond', $r) }}">@csrf<input type="hidden" name="action" value="decline"><button class="tbtn tbtn-sm tbtn-ghostdark">{{ __('Decline') }}</button></form>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif

        @if ($connected->isNotEmpty())
            <section class="panel">
                <div class="panel-head"><h2>{!! icon('user-check') !!} {{ __('Your study buddies') }}</h2></div>
                @foreach ($connected as $r)
                    @php
                        $other = $r->from_user_id === $me->id ? $r->to : $r->from;
                        $wa = $buddyProfiles[$other?->id] ?? null;
                    @endphp
                    @if ($other)
                        <div class="cm-req">
                            <span class="cm-av">@if ($other->avatar)<img src="{{ media($other->avatar) }}" alt="">@else{{ initials($other->name) }}@endif</span>
                            <div class="cm-req-t">
                                <strong>{{ $other->name }}</strong>
                                @if ($other->phone)<small><a href="tel:{{ $other->phone }}">{{ $other->phone }}</a></small>@endif
                            </div>
                            <div class="cm-req-act">
                                @if ($wa ?: bd_phone($other->phone))<a href="https://wa.me/88{{ $wa ?: bd_phone($other->phone) }}" target="_blank" rel="noopener" class="tbtn tbtn-sm tbtn-green">{!! icon('whatsapp') !!} WhatsApp</a>@endif
                                @if ($other->phone)<a href="tel:{{ $other->phone }}" class="tbtn tbtn-sm tbtn-ghostdark">{!! icon('phone') !!} {{ __('Call') }}</a>@endif
                            </div>
                        </div>
                    @endif
                @endforeach
            </section>
        @endif

        <section class="panel">
            <div class="panel-head"><h2>{!! icon('search') !!} {{ __('Suggested partners') }}</h2></div>
            @if (! $profile)
                <p class="muted">{{ __('Fill in your study profile and we will show students from your course who study the same subjects at the same time.') }}</p>
            @elseif (! $profile->is_active)
                <p class="muted">{{ __('Your profile is paused. Turn it on to see and be seen by other students.') }}</p>
            @elseif ($matches->isEmpty())
                <p class="muted">{{ __('No one from your course has joined yet. Ask your batchmates in the group to turn on study buddy.') }}</p>
            @else
                <ul class="cm-matches">
                    @foreach ($matches as $m)
                        @php $existing = $requestWith[$m->user_id] ?? null; @endphp
                        <li class="cm-match">
                            <span class="cm-av">@if ($m->user?->avatar)<img src="{{ media($m->user->avatar) }}" alt="">@else{{ initials($m->user?->name) }}@endif</span>
                            <div class="cm-match-t">
                                <strong>{{ $m->user?->name }}</strong>
                                <div class="cm-match-tags">
                                    @if ($m->batch_id && $m->batch_id === $profile->batch_id)<span class="cm-tag is-hot">{{ __('Same batch') }}</span>@elseif ($m->batch)<span class="cm-tag">{{ $m->batch->name }}</span>@endif
                                    @if ($m->preferred_time)<span class="cm-tag">{{ __(\App\Models\StudyBuddyProfile::TIMES[$m->preferred_time] ?? $m->preferred_time) }}</span>@endif
                                    <span class="cm-tag">{{ __(\App\Models\StudyBuddyProfile::MODES[$m->mode] ?? $m->mode) }}</span>
                                    @if ($m->branch)<span class="cm-tag">{{ $m->branch->name }}</span>@endif
                                    @foreach ($m->shared as $sid)@if (isset($subjectNames[$sid]))<span class="cm-tag is-match">{{ $subjectNames[$sid] }}</span>@endif @endforeach
                                </div>
                                @if ($m->about)<p>{{ $m->about }}</p>@endif
                            </div>
                            <div class="cm-match-act">
                                @if (! $existing)
                                    <details class="cm-send">
                                        <summary class="tbtn tbtn-sm tbtn-red">{!! icon('send') !!} {{ __('Send request') }}</summary>
                                        <form method="POST" action="{{ route('student.buddy.request', $m) }}">
                                            @csrf
                                            <label class="sr-only" for="msg-{{ $m->id }}">{{ __('Short message (optional)') }}</label>
                                            <input class="input" id="msg-{{ $m->id }}" name="message" maxlength="300" placeholder="{{ __('For example: I study pharmacology at night, want to revise together?') }}">
                                            <button class="tbtn tbtn-sm tbtn-red">{{ __('Send') }}</button>
                                        </form>
                                    </details>
                                @elseif ($existing->status === 'pending' && $existing->from_user_id === $me->id)
                                    <span class="cm-tag">{{ __('Request sent') }}</span>
                                    <form method="POST" action="{{ route('student.buddy.cancel', $existing) }}">@csrf<button class="cm-link-btn">{{ __('Withdraw') }}</button></form>
                                @elseif ($existing->status === 'pending')
                                    <span class="cm-tag is-hot">{{ __('Wants to study with you') }}</span>
                                @elseif ($existing->status === 'accepted')
                                    <span class="cm-tag is-match">{{ __('Connected') }}</span>
                                @else
                                    <span class="cm-tag">{{ __('Declined') }}</span>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <form method="POST" action="{{ route('student.buddy.save') }}" class="panel cm-buddy-form">
        @csrf
        <div class="panel-head"><h2>{!! icon('user') !!} {{ __('My study profile') }}</h2></div>
        @include('site.partials.errors')
        <div class="field">
            <label for="sb-enr">{{ __('Course and batch') }}</label>
            <select class="select" id="sb-enr" name="enrollment_id" required>
                @foreach ($enrollments as $e)
                    <option value="{{ $e->id }}" @selected((int) old('enrollment_id') === $e->id || (! old('enrollment_id') && $profile && $profile->course_id === $e->course_id && $profile->batch_id === $e->batch_id))>{{ $e->course?->title }}@if ($e->batch) / {{ $e->batch->name }}@endif</option>
                @endforeach
            </select>
        </div>
        <fieldset class="field cm-subjects">
            <legend>{{ __('Subjects you want to study together') }}</legend>
            <div class="cm-subject-grid">
                @foreach ($subjects as $s)
                    <label class="cm-check"><input type="checkbox" name="subjects[]" value="{{ $s->id }}" @checked(in_array($s->id, array_map('intval', (array) $mySubjects), true))> <span>{{ $s->label() }}</span></label>
                @endforeach
            </div>
        </fieldset>
        <div class="form-row">
            <div class="field">
                <label for="sb-time">{{ __('Best time') }}</label>
                <select class="select" id="sb-time" name="preferred_time">
                    <option value="">{{ __('Any time') }}</option>
                    @foreach (\App\Models\StudyBuddyProfile::TIMES as $k => $l)<option value="{{ $k }}" @selected(old('preferred_time', $profile?->preferred_time) === $k)>{{ __($l) }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="sb-mode">{{ __('How') }}</label>
                <select class="select" id="sb-mode" name="mode">
                    @foreach (\App\Models\StudyBuddyProfile::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', $profile?->mode ?? 'online') === $k)>{{ __($l) }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="field">
            <label for="sb-wa">{{ __('WhatsApp number (optional)') }}</label>
            <input class="input" id="sb-wa" name="whatsapp" value="{{ old('whatsapp', $profile?->whatsapp) }}" inputmode="tel" maxlength="20" placeholder="01XXXXXXXXX">
            <div class="hint">{{ __('Shown only to students who accept your request, or whose request you accept.') }}</div>
        </div>
        <div class="field">
            <label for="sb-about">{{ __('About you (optional)') }}</label>
            <textarea class="textarea" id="sb-about" name="about" rows="3" maxlength="500" placeholder="{{ __('For example: Weak in midwifery, strong in anatomy. Prefer voice calls after 9 PM.') }}">{{ old('about', $profile?->about) }}</textarea>
        </div>
        <input type="hidden" name="is_active" value="0">
        <label class="cm-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $profile?->is_active ?? true))> <span>{{ __('Show me to other students') }}</span></label>
        <button class="btn btn-primary mt-2">{!! icon('check') !!} {{ $profile ? __('Save profile') : __('Start matching') }}</button>
    </form>
</div>
@endif
@endsection
