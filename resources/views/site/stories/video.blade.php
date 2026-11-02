@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Share a video review'))
@push('robots')<meta name="robots" content="noindex">@endpush
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success stories' => route('stories.index'), 'Video review' => null], 'title' => 'Share a video review', 'text' => '30 to 60 seconds on your phone is enough. It goes live after the Academy watches it.'])
<section class="page-body"><div class="container st-form-wrap">
@if ($courses->isEmpty())
    <div class="empty st-empty">
        {!! icon('video') !!}
        <h3>{{ __('Video reviews are for enrolled students') }}</h3>
        <p>{{ __('Once your enrollment is approved you can share how the course helped you.') }}</p>
        <a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('Browse courses') }}</a>
    </div>
@else
<form method="POST" action="{{ route('stories.video.store') }}" enctype="multipart/form-data" class="form-card st-form" x-data="videoPick" data-msg-size="{{ __('This file is larger than 60 MB.') }}" data-msg-long="{{ __('Your video is :s seconds. Please keep it under 60 seconds.') }}" data-msg-short="{{ __('Your video is only :s seconds. Aim for 30 to 60 seconds.') }}">
    @csrf
    @include('site.partials.errors')
    <ul class="st-tips">
        <li>{{ __('Hold the phone upright, face a window for light, speak in a quiet room.') }}</li>
        <li>{{ __('Say your name, your batch, the exam you passed and one thing that helped.') }}</li>
    </ul>
    <div class="form-row">
        <div class="field">
            <label for="sv_course">{{ __('Course') }} <span class="req">*</span></label>
            <select class="select" id="sv_course" name="course_id" required>
                @foreach ($courses as $c)<option value="{{ $c->id }}" @selected((int) old('course_id') === $c->id)>{{ $c->title }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="sv_exam">{{ __('Exam you passed') }}</label>
            <select class="select" id="sv_exam" name="exam">
                <option value="">{{ __('Not yet / not listed') }}</option>
                @foreach (\App\Models\SuccessEntry::EXAMS as $k => $l)<option value="{{ $k }}" @selected(old('exam') === $k)>{{ __($l) }}</option>@endforeach
            </select>
        </div>
    </div>
    <div class="field">
        <label for="sv_batch">{{ __('Batch') }}</label>
        <input class="input" id="sv_batch" name="batch" value="{{ old('batch') }}" maxlength="120" placeholder="{{ __('For example: BNMC Evening Batch 2025') }}">
    </div>
    <div class="field">
        <label for="sv_file">{{ __('Upload the video') }}</label>
        <input class="input" id="sv_file" name="video" type="file" accept="video/mp4,video/webm,video/quicktime" @change="check">
        <small class="st-help">{{ __('MP4, WebM or MOV, 30 to 60 seconds, up to 60 MB.') }}</small>
        <p class="st-warn" x-show="hasWarning" x-text="warning" x-cloak role="alert"></p>
    </div>
    <p class="st-or"><span>{{ __('or') }}</span></p>
    <div class="field">
        <label for="sv_url">{{ __('Paste a YouTube or Facebook link') }}</label>
        <input class="input" id="sv_url" name="video_url" type="url" value="{{ old('video_url') }}" maxlength="255" placeholder="https://youtu.be/...">
    </div>
    <div class="field">
        <label for="sv_poster">{{ __('Cover photo (optional)') }}</label>
        <input class="input" id="sv_poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="field">
        <label for="sv_quote">{{ __('One line about your experience') }}</label>
        <input class="input" id="sv_quote" name="quote" value="{{ old('quote') }}" maxlength="300">
    </div>
    <label class="check st-consent"><input type="checkbox" name="consent" value="1" required @checked(old('consent'))> <span>{{ __('I agree that Smart Vision Academy may show this video with my name on its website and social pages.') }}</span></label>
    <button class="btn btn-primary btn-lg" :disabled="tooLong">{!! icon('upload') !!} {{ __('Send for review') }}</button>
</form>
@endif
</div></section>
@endsection
