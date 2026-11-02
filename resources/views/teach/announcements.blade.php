@extends('teach.layout')
@section('title', __('Announcements'))

@section('content')
<div class="row row-cards">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Posted') }}</h3></div>
            @forelse ($announcements as $a)
                <div class="t-doubt">
                    <div class="d-flex flex-wrap gap-2 align-items-baseline">
                        <strong class="me-auto">{{ $a->title }}</strong>
                        @if ($a->published_at && $a->published_at->isFuture())<span class="badge bg-blue-lt">{{ __('Scheduled') }}</span>@endif
                        <form method="POST" action="{{ route('teach.announcements.destroy', $a) }}" data-confirm="{{ __('Delete this announcement?') }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger btn-icon" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">{!! icon('trash') !!}</button>
                        </form>
                    </div>
                    <div class="small text-secondary">{{ $a->course?->title }} · {{ $a->batch?->name ?? __('Every batch') }} · {{ local_date($a->published_at, 'd M Y, h:i A') }}@if ($a->author) · {{ $a->author->name }}@endif</div>
                    <p>{{ $a->body }}</p>
                </div>
            @empty
                <div class="card-body text-secondary">{{ __('No announcements yet.') }}</div>
            @endforelse
            @if ($announcements->hasPages())<div class="card-footer">{{ $announcements->links() }}</div>@endif
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('teach.announcements.store') }}" class="card">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('New announcement') }}</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="a-course">{{ __('Course') }}</label>
                    <select id="a-course" name="course_id" class="form-select" required>
                        @foreach ($courses as $id => $t)<option value="{{ $id }}" @selected(old('course_id') == $id)>{{ $t }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="a-batch">{{ __('Batch') }}</label>
                    <select id="a-batch" name="batch_id" class="form-select" data-batch-for="course_id">
                        <option value="">{{ __('Every batch') }}</option>
                        @foreach ($batches as $b)<option value="{{ $b->id }}" data-course="{{ $b->course_id }}" @selected(old('batch_id') == $b->id)>{{ $b->name }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="a-title">{{ __('Title') }}</label>
                    <input id="a-title" name="title" class="form-control" maxlength="200" required value="{{ old('title') }}" placeholder="{{ __('For example: Friday class moved to 8 PM') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label required" for="a-body">{{ __('Message') }}</label>
                    <textarea id="a-body" name="body" rows="5" class="form-control" maxlength="3000" required>{{ old('body') }}</textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="a-at">{{ __('Publish at') }}</label>
                    <input id="a-at" type="datetime-local" name="published_at" class="form-control" value="{{ old('published_at') }}">
                    <div class="form-hint">{{ __('Leave empty to publish now.') }}</div>
                </div>
                <label class="form-check"><input type="checkbox" class="form-check-input" name="notify" value="1" checked><span class="form-check-label">{{ __('Also send it as a notification') }}</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100" @disabled($courses->isEmpty())>{!! icon('send') !!} {{ __('Post announcement') }}</button></div>
        </form>
    </div>
</div>
@endsection
