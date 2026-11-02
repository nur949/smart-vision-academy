@extends('teach.layout')
@section('title', $course->title)
@section('pretitle', __('My courses'))
@section('actions')
    <a href="{{ route('teach.students', ['course' => $course->id]) }}" class="btn btn-outline-secondary">{!! icon('bar-chart') !!} {{ __('Student progress') }}</a>
    @if ($modules->isNotEmpty())<a href="{{ route('teach.lessons.create', $course) }}" class="btn btn-primary">{!! icon('plus') !!} {{ __('Add lesson') }}</a>@endif
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Chapters and lessons') }}</h3></div>
            @forelse ($modules as $m)
                <div class="t-module">
                    <div class="t-module-head">
                        <h3>{{ $m->title }}</h3>
                        @if ($m->batch)<span class="badge bg-azure-lt">{{ $m->batch->name }}</span>@endif
                        @if ($m->subject)<span class="badge bg-secondary-lt">{{ $m->subject->name }}</span>@endif
                        @unless ($m->is_active)<span class="badge bg-secondary-lt">{{ __('Hidden') }}</span>@endunless
                        <a href="{{ route('teach.lessons.create', [$course, 'module' => $m->id]) }}" class="btn btn-sm btn-outline-secondary">{!! icon('plus') !!} {{ __('Lesson') }}</a>
                    </div>
                    @if ($m->lessons->isEmpty())
                        <div class="px-3 py-3 small text-secondary">{{ __('No lessons in this chapter yet.') }}</div>
                    @else
                        <ul class="t-list">
                            @foreach ($m->lessons as $l)
                                <li>
                                    <span class="text-secondary">{!! icon($l->typeIcon()) !!}</span>
                                    <div class="t-main">
                                        <strong>{{ $l->title }}</strong>
                                        <small>
                                            {{ __($l->typeLabel()) }}
                                            @if ($l->live_at) · {{ local_date($l->live_at, 'd M Y, h:i A') }}@endif
                                            @if ($l->all_materials_count) · {{ __(':n files', ['n' => num($l->all_materials_count)]) }}@endif
                                        </small>
                                        @if ($l->approval_status === 'rejected' && $l->review_note)<small class="d-block text-danger">{{ __('Review note: :note', ['note' => $l->review_note]) }}</small>@endif
                                    </div>
                                    <div class="t-act">
                                        @if ($l->approval_status !== 'approved')
                                            <span class="badge {{ $l->approval_status === 'rejected' ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ __($l->approvalLabel()) }}</span>
                                        @elseif (! $l->is_active)
                                            <span class="badge bg-secondary-lt">{{ __('Hidden') }}</span>
                                        @endif
                                        <a href="{{ route('teach.lessons.recording', $l) }}" class="btn btn-sm btn-outline-secondary">{{ __('Recording and files') }}</a>
                                        <a href="{{ route('teach.lessons.edit', $l) }}" class="btn btn-sm btn-outline-secondary btn-icon" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}">{!! icon('edit') !!}</a>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @empty
                <div class="card-body text-secondary">{{ __('This course has no chapters yet. Add the first chapter to start adding lessons.') }}</div>
            @endforelse
        </div>
    </div>

    <div class="col-lg-4">
        <form method="POST" action="{{ route('teach.modules.store', $course) }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('Add a chapter') }}</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="m-title">{{ __('Chapter title') }}</label>
                    <input id="m-title" name="title" class="form-control" maxlength="200" required value="{{ old('title') }}" placeholder="{{ __('For example: Fundamentals of Nursing, Part 2') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="m-subject">{{ __('Subject') }}</label>
                    <select id="m-subject" name="subject_id" class="form-select"><option value="">{{ __('None') }}</option>@foreach ($subjects as $id => $n)<option value="{{ $id }}" @selected(old('subject_id') == $id)>{{ $n }}</option>@endforeach</select>
                </div>
                <div>
                    <label class="form-label" for="m-batch">{{ __('Batch') }}</label>
                    <select id="m-batch" name="batch_id" class="form-select"><option value="">{{ __('Every batch') }}</option>@foreach ($batches as $id => $n)<option value="{{ $id }}" @selected(old('batch_id') == $id)>{{ $n }}</option>@endforeach</select>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100">{{ __('Add chapter') }}</button></div>
        </form>
    </div>
</div>
@endsection
