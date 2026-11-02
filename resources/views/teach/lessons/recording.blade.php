@extends('teach.layout')
@section('title', __('Recording and files'))
@section('pretitle', $lesson->module->course->title.' / '.$lesson->title)
@section('actions')
    <a href="{{ route('teach.lessons.edit', $lesson) }}" class="btn btn-outline-secondary">{!! icon('edit') !!} {{ __('Edit lesson') }}</a>
    <a href="{{ route('teach.courses.show', $lesson->module->course) }}" class="btn btn-outline-secondary">{!! icon('arrow-left') !!} {{ __('Back to course') }}</a>
@endsection

@section('content')
<div class="row row-cards">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('teach.lessons.recording.save', $lesson) }}" enctype="multipart/form-data" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('Class recording') }}</h3></div>
            <div class="card-body">
                @if ($lesson->video_url)
                    <p class="small mb-3">{{ __('Current link:') }} <a href="{{ $lesson->video_url }}" target="_blank" rel="noopener" class="text-break">{{ $lesson->video_url }}</a></p>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="r-url">{{ __('YouTube, Vimeo or Google Drive link') }}</label>
                    <input id="r-url" type="url" name="video_url" class="form-control" maxlength="255" value="{{ old('video_url') }}" placeholder="https://youtu.be/...">
                    <div class="form-hint">{{ __('Upload the recording as unlisted on YouTube and paste the link here. It plays inside the student lesson page.') }}</div>
                </div>
                <div>
                    <label class="form-label" for="r-file">{{ __('Or upload the video file') }}</label>
                    <input id="r-file" type="file" name="video" class="form-control" accept="video/mp4,video/webm">
                    <div class="form-hint">{{ __('MP4 or WebM, up to 100 MB. A link is better for long classes.') }}</div>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-primary">{!! icon('upload') !!} {{ __('Save recording') }}</button></div>
        </form>

        <form method="POST" action="{{ route('teach.materials.store', $lesson) }}" enctype="multipart/form-data" class="card mb-3">
            @csrf
            <div class="card-header"><h3 class="card-title">{{ __('Add a PDF or link') }}</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label required" for="mt-title">{{ __('Title') }}</label>
                    <input id="mt-title" name="title" class="form-control" maxlength="200" required value="{{ old('title') }}" placeholder="{{ __('For example: Lecture sheet, Practice sheet') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="mt-file">{{ __('PDF file') }}</label>
                    <input id="mt-file" type="file" name="file" class="form-control" accept="application/pdf">
                    <div class="form-hint">{{ __('Up to 50 MB.') }}</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="mt-url">{{ __('Or a Google Drive link') }}</label>
                    <input id="mt-url" type="url" name="url" class="form-control" maxlength="255" value="{{ old('url') }}">
                </div>
                <label class="form-check form-switch"><input type="checkbox" class="form-check-input" name="allow_download" value="1" checked><span class="form-check-label">{{ __('Allow download') }}</span></label>
            </div>
            <div class="card-footer"><button class="btn btn-primary">{!! icon('plus') !!} {{ __('Add file') }}</button></div>
        </form>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title">{{ __('Files on this lesson') }}</h3></div>
            @if ($lesson->allMaterials->isEmpty() && ! $lesson->file)
                <div class="card-body text-secondary">{{ __('No files yet.') }}</div>
            @else
                <ul class="t-list">
                    @if ($lesson->file)
                        <li>
                            <span class="text-secondary">{!! icon('file-text') !!}</span>
                            <div class="t-main"><strong>{{ __('Lesson file') }}</strong><small>{{ __('Attached on the lesson form') }}</small></div>
                            <div class="t-act"><a href="{{ route('teach.lessons.file', $lesson) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{{ __('Open') }}</a></div>
                        </li>
                    @endif
                    @foreach ($lesson->allMaterials as $mat)
                        <li>
                            <span class="text-secondary">{!! icon($mat->file ? 'file-text' : 'link') !!}</span>
                            <div class="t-main">
                                <strong>{{ $mat->title }}</strong>
                                <small>
                                    @if ($mat->approval_status !== 'approved')<span class="badge {{ $mat->approval_status === 'rejected' ? 'bg-red-lt' : 'bg-yellow-lt' }}">{{ __($mat->approvalLabel()) }}</span>@else{{ __('Visible to students') }}@endif
                                </small>
                                @if ($mat->approval_status === 'rejected' && $mat->review_note)<small class="d-block text-danger">{{ __('Review note: :note', ['note' => $mat->review_note]) }}</small>@endif
                            </div>
                            <div class="t-act">
                                <a href="{{ route('teach.materials.show', $mat) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{{ __('Open') }}</a>
                                <form method="POST" action="{{ route('teach.materials.destroy', $mat) }}" data-confirm="{{ __('Remove this file from the lesson?') }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger btn-icon" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">{!! icon('trash') !!}</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
