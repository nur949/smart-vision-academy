@extends('teach.layout')
@section('title', $lesson->exists ? __('Edit lesson') : __('Add lesson'))
@section('pretitle', $course->title)
@push('head')<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.snow.css">@endpush
@push('scripts')<script src="https://cdn.jsdelivr.net/npm/quill@2.0.3/dist/quill.js"></script>@endpush

@section('content')
@php $types = collect(\App\Http\Controllers\Teach\CourseController::TYPES)->mapWithKeys(fn ($t) => [$t => __(\App\Models\Taxonomy::LESSON_TYPES[$t])]); @endphp
<form method="POST" action="{{ $lesson->exists ? route('teach.lessons.update', $lesson) : route('teach.lessons.store', $course) }}" enctype="multipart/form-data" class="row row-cards">
    @csrf
    @if ($lesson->exists) @method('PUT') @endif
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                @if ($lesson->exists && $lesson->approval_status === 'rejected' && $lesson->review_note)
                    <div class="alert alert-warning">{{ __('Review note: :note', ['note' => $lesson->review_note]) }}</div>
                @endif
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label required" for="l-module">{{ __('Chapter') }}</label>
                        <select id="l-module" name="module_id" class="form-select" required>
                            @foreach ($modules as $id => $title)<option value="{{ $id }}" @selected(old('module_id', $lesson->module_id) == $id)>{{ $title }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required" for="l-type">{{ __('Lesson type') }}</label>
                        <select id="l-type" name="type" class="form-select" required>
                            @foreach ($types as $k => $label)<option value="{{ $k }}" @selected(old('type', $lesson->type) === $k)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label required" for="l-title">{{ __('Title') }}</label>
                        <input id="l-title" name="title" class="form-control" maxlength="200" required value="{{ old('title', $lesson->title) }}" placeholder="{{ __('For example: Lecture 4, Medication administration') }}">
                    </div>

                    <div class="col-12" data-show-when="type=live">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label" for="l-live-url">{{ __('Zoom or Google Meet link') }}</label>
                                <input id="l-live-url" type="url" name="live_url" class="form-control" maxlength="255" value="{{ old('live_url', $lesson->live_url) }}" placeholder="https://meet.google.com/...">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="l-live-at">{{ __('Class time') }}</label>
                                <input id="l-live-at" type="datetime-local" name="live_at" class="form-control" value="{{ old('live_at', $lesson->live_at?->format('Y-m-d\TH:i')) }}">
                            </div>
                            @unless ($lesson->exists)
                                <div class="col-12"><label class="form-check"><input type="checkbox" class="form-check-input" name="notify" value="1" checked><span class="form-check-label">{{ __('Tell the enrolled students about this class') }}</span></label></div>
                            @endunless
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="l-video">{{ __('Video or recording link') }}</label>
                        <input id="l-video" type="url" name="video_url" class="form-control" maxlength="255" value="{{ old('video_url', $lesson->video_url) }}" placeholder="https://youtu.be/...">
                        <div class="form-hint">{{ __('YouTube (unlisted), Vimeo or Google Drive. It plays inside the student lesson page.') }}</div>
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="l-file">{{ __('PDF or lecture sheet') }}</label>
                        <input id="l-file" type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png,.webp">
                        <div class="form-hint">{{ __('Up to 50 MB. Stored privately; only enrolled students can open it.') }}</div>
                        @if ($lesson->file)
                            <div class="mt-2 d-flex flex-wrap gap-3 align-items-center small">
                                <a href="{{ route('teach.lessons.file', $lesson) }}" target="_blank" rel="noopener">{!! icon('file-text') !!} {{ __('Open current file') }}</a>
                                <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="remove_file" value="1"><span class="form-check-label">{{ __('Remove file') }}</span></label>
                            </div>
                        @endif
                    </div>

                    <div class="col-12">
                        <label class="form-label" for="l-body">{{ __('Notes or assignment instructions') }}</label>
                        <input type="hidden" name="body" id="l-body" value="{{ old('body', $lesson->body) }}">
                        <div data-richtext="l-body" style="min-height:180px"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label" for="l-duration">{{ __('Duration (minutes)') }}</label>
                    <input id="l-duration" type="number" name="duration_minutes" min="1" max="600" class="form-control" value="{{ old('duration_minutes', $lesson->duration_minutes) }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="l-publish">{{ __('Publish from') }}</label>
                    <input id="l-publish" type="datetime-local" name="publish_at" class="form-control" value="{{ old('publish_at', $lesson->publish_at?->format('Y-m-d\TH:i')) }}">
                    <div class="form-hint">{{ __('Leave empty to publish right away.') }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="l-order">{{ __('Position in chapter') }}</label>
                    <input id="l-order" type="number" name="sort_order" min="0" max="9999" class="form-control" value="{{ old('sort_order', $lesson->sort_order) }}">
                </div>
                <label class="form-check form-switch mb-2"><input type="checkbox" class="form-check-input" name="allow_download" value="1" @checked(old('allow_download', $lesson->allow_download))><span class="form-check-label">{{ __('Allow file download') }}</span></label>
                <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="is_active" value="1" @checked(old('is_active', $lesson->exists ? $lesson->is_active : true))><span class="form-check-label">{{ __('Visible to students') }}</span></label>
            </div>
            <div class="card-footer">
                @if (\App\Models\Lesson::approvalRequired())<p class="small text-secondary">{{ __('The academy reviews new lessons and changes to links, files or notes before students see them.') }}</p>@endif
                <button class="btn btn-primary w-100">{{ __('Save lesson') }}</button>
                <a href="{{ route('teach.courses.show', $course) }}" class="btn btn-link w-100 mt-1">{{ __('Cancel') }}</a>
            </div>
        </div>
    </div>
</form>
@endsection
