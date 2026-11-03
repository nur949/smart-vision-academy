@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('My Applications'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), 'My Applications' => null], 'title' => 'My *applications*', 'text' => 'Personal records entered by you. These are not updates from the employer.'])
@include('site.jobs._nav')

<section class="page-body">
    <div class="container">
        @if ($ownApplications->isNotEmpty())
            <h2 class="jb-h2">{{ __('Applications made on this site') }}</h2>
            <div class="jb-own-list">
                @foreach ($ownApplications as $a)
                    <div class="jb-track">
                        <div class="jb-track-head">
                            <div><h3>@if ($a->job)<a href="{{ $a->job->url() }}">{{ $a->job->label() }}</a>@endif</h3><p class="jb-muted small">{{ $a->reference ? __('Reference :ref', ['ref' => $a->reference]) : __('Draft, not submitted') }}@if ($a->submitted_at) · {{ __('Submitted :d', ['d' => local_date($a->submitted_at, 'd M Y, h:i A')]) }}@endif</p></div>
                            <span class="jb-status jb-status-{{ $a->status }}">{{ $a->statusLabel() }}</span>
                        </div>
                        @if ($a->status === 'draft' && $a->job)<a href="{{ route('jobs.apply', $a->job->slug) }}" class="btn btn-outline btn-sm">{{ __('Finish and submit') }}</a>@endif
                        <p class="jb-muted small">{{ $a->job?->employer_id ? __('This status is set by the employer.') : __('This status is set by the Academy recruitment team.') }}</p>
                    </div>
                @endforeach
            </div>
        @endif

        <h2 class="jb-h2">{{ __('Jobs you are tracking') }}</h2>
        <p class="jb-note">{!! icon('alert') !!} {{ __('You set these statuses yourself. Opening an employer link does not mark a job as applied.') }}</p>
        @forelse ($saves as $s)
            @php $job = $s->job; $open = $job->isOpen(); @endphp
            <form method="POST" action="{{ route('jobs.saves.update', $s) }}" class="jb-track {{ $open ? '' : 'is-closed' }}">
                @csrf @method('PUT')
                <div class="jb-track-head">
                    <div>
                        <h3><a href="{{ $job->url() }}">{{ $job->label() }}</a></h3>
                        <p class="jb-muted small">{{ $job->organisation }} · {{ __('Deadline') }}: {{ $job->deadlineText() ?: __('Not stated') }} · <span class="jb-state {{ $open ? 'is-open' : 'is-closed' }}">{{ $open ? __('Open') : __('Closed') }}</span></p>
                    </div>
                    <span class="jb-status jb-status-{{ $s->status }}">{{ $s->statusLabel() }}</span>
                </div>
                <div class="jb-track-grid">
                    <label class="field"><span>{{ __('My status') }}</span>
                        <select name="status" class="select">@foreach (\App\Models\JobSave::STATUSES as $k => $l)<option value="{{ $k }}" @selected($s->status === $k)>{{ __($l) }}</option>@endforeach</select>
                    </label>
                    <label class="field"><span>{{ __('Date I applied') }}</span><input type="date" name="applied_on" class="input" value="{{ $s->applied_on?->toDateString() }}" max="{{ now('Asia/Dhaka')->toDateString() }}"></label>
                    <label class="field"><span>{{ __('Interview date') }}</span><input type="date" name="interview_on" class="input" value="{{ $s->interview_on?->toDateString() }}"></label>
                    <label class="field jb-track-note"><span>{{ __('My notes') }}</span><textarea name="note" class="textarea" rows="2" maxlength="2000" placeholder="{{ __('For example: documents sent, admit card number') }}">{{ $s->note }}</textarea></label>
                </div>
                <div class="jb-track-foot">
                    @if ($open && $job->deadline_date)
                        <label class="jb-check"><input type="checkbox" name="remind" value="1" @checked($s->remind)> {{ __('Remind me 3 days before the deadline') }}</label>
                    @endif
                    <button class="btn btn-primary btn-sm">{{ __('Save') }}</button>
                    @if ($open && $job->apply_url && ! $job->is_own)<a href="{{ $job->apply_url }}" target="_blank" rel="noopener noreferrer nofollow" class="btn btn-outline btn-sm">{{ __('Open original advert') }} {!! icon('arrow-up-right') !!}</a>@endif
                </div>
            </form>
        @empty
            <div class="empty">{!! icon('clipboard-check') !!}<h3>{{ __('Nothing to track yet') }}</h3><p>{{ __('Save a job first, then record here when you apply and when you get an interview.') }} <a href="{{ route('jobs.index') }}">{{ __('Find jobs') }}</a></p></div>
        @endforelse
    </div>
</section>
@endsection
