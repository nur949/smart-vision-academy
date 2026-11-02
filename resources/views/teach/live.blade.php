@extends('teach.layout')
@section('title', __('Live classes'))

@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Starting soon') }}</h3></div>
            @if ($soon->isEmpty())
                <div class="card-body text-secondary">{{ __('No class in the next three hours.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($soon as $l)
                        <li>
                            <div class="t-when"><b>{{ local_date($l->live_at, 'h:i') }}</b><small>{{ local_date($l->live_at, 'A') }}</small></div>
                            <div class="t-main"><strong>{{ $l->title }}</strong><small>{{ $l->module?->course?->title }}@if ($l->module?->batch) · {{ $l->module->batch->name }}@endif</small></div>
                            <div class="t-act">
                                @if ($l->live_url)<a href="{{ $l->live_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-primary">{!! icon('video') !!} {{ __('Start class') }}</a>@endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Upcoming') }}</h3></div>
            @if ($upcoming->isEmpty())
                <div class="card-body text-secondary">{{ __('Nothing scheduled yet. Use the form to set up your next class.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($upcoming as $l)
                        <li>
                            <div class="t-when"><b>{{ local_date($l->live_at, 'd') }}</b><small>{{ local_date($l->live_at, 'M') }}</small></div>
                            <div class="t-main">
                                <strong>{{ $l->title }}</strong>
                                <small>{{ $l->module?->course?->title }}@if ($l->module?->batch) · {{ $l->module->batch->name }}@endif · {{ local_date($l->live_at, 'l, h:i A') }}</small>
                            </div>
                            <div class="t-act">
                                @if (! $l->isApproved())
                                    <span class="badge {{ $l->approval_status === 'rejected' ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ __($l->approvalLabel()) }}</span>
                                @elseif ($l->students_notified_at)
                                    <span class="badge bg-green-lt">{{ __('Students notified') }}</span>
                                @else
                                    <form method="POST" action="{{ route('teach.live.notify', $l) }}">@csrf<button class="btn btn-sm btn-outline-secondary">{!! icon('bell') !!} {{ __('Notify students') }}</button></form>
                                @endif
                                <a href="{{ route('teach.lessons.edit', $l) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">{!! icon('edit') !!}</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">{{ __('Add the recording') }}</h3></div>
            @if ($needsRecording->isEmpty())
                <div class="card-body text-secondary">{{ __('Every class from the last 30 days has its recording.') }}</div>
            @else
                <ul class="t-list">
                    @foreach ($needsRecording as $l)
                        <li>
                            <div class="t-when"><b>{{ local_date($l->live_at, 'd') }}</b><small>{{ local_date($l->live_at, 'M') }}</small></div>
                            <div class="t-main"><strong>{{ $l->title }}</strong><small>{{ $l->module?->course?->title }}</small></div>
                            <div class="t-act"><a href="{{ route('teach.lessons.recording', $l) }}" class="btn btn-sm btn-outline-primary">{!! icon('upload') !!} {{ __('Add recording') }}</a></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('teach.live.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('Schedule a class') }}</h3></div>
            <div class="card-body">
                @if ($modules->isEmpty())
                    <p class="text-secondary mb-0">{{ __('Add a chapter to one of your courses first.') }} <a href="{{ route('teach.courses.index') }}">{{ __('My courses') }}</a></p>
                @else
                    <div class="mb-3">
                        <label class="form-label required" for="s-module">{{ __('Course and chapter') }}</label>
                        <select id="s-module" name="module_id" class="form-select" required>
                            @foreach ($modules->groupBy(fn ($m) => $m->course?->title) as $courseTitle => $list)
                                <optgroup label="{{ $courseTitle }}">
                                    @foreach ($list as $m)<option value="{{ $m->id }}" @selected(old('module_id') == $m->id)>{{ $m->title }}{{ $m->batch ? ' ('.$m->batch->name.')' : '' }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="s-title">{{ __('Class topic') }}</label>
                        <input id="s-title" name="title" class="form-control" maxlength="200" required value="{{ old('title') }}" placeholder="{{ __('For example: Fluid and electrolyte balance') }}">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-7">
                            <label class="form-label required" for="s-at">{{ __('Date and time') }}</label>
                            <input id="s-at" type="datetime-local" name="live_at" class="form-control" required value="{{ old('live_at') }}">
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="s-dur">{{ __('Minutes') }}</label>
                            <input id="s-dur" type="number" name="duration_minutes" min="10" max="600" class="form-control" value="{{ old('duration_minutes', 60) }}">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label required" for="s-url">{{ __('Zoom or Google Meet link') }}</label>
                        <input id="s-url" type="url" name="live_url" class="form-control" maxlength="255" required value="{{ old('live_url') }}" placeholder="https://zoom.us/j/...">
                    </div>
                    <label class="form-check"><input type="checkbox" class="form-check-input" name="notify" value="1" checked><span class="form-check-label">{{ __('Tell the enrolled students now') }}</span></label>
                @endif
            </div>
            @if ($modules->isNotEmpty())
                <div class="card-footer"><button class="btn btn-primary w-100">{!! icon('calendar') !!} {{ __('Schedule class') }}</button></div>
            @endif
        </form>
    </div>
</div>
@endsection
