@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Ask a question'))
@push('robots')<meta name="robots" content="noindex, follow">@endpush
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-community.css') }}?v={{ filemtime(public_path('assets/site/mod-community.css')) }}">@endpush
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Community' => route('community.index'), 'Doubt forum' => route('forum.index'), 'Ask a question' => null], 'title' => 'Ask a *question*', 'text' => 'Plain text only. Add a photo of the page if the question has a diagram.'])
<section class="page-body"><div class="container">
<div class="cm-forum">
    <form method="POST" action="{{ route('forum.store') }}" enctype="multipart/form-data" class="form-card cm-ask">
        @csrf
        @include('site.partials.errors')
        <div class="field">
            <label for="title">{{ __('Title') }} <span class="req">*</span></label>
            <input class="input" id="title" name="title" value="{{ old('title') }}" required minlength="10" maxlength="200" placeholder="{{ __('For example: Why is magnesium sulphate given in eclampsia?') }}">
            <div class="hint">{{ __('One line that says exactly what you want to know.') }}</div>
        </div>
        <div class="field">
            <label for="subject_id">{{ __('Subject') }}</label>
            <select class="select" id="subject_id" name="subject_id">
                <option value="">{{ __('Choose a subject') }}</option>
                @foreach ($subjects as $s)<option value="{{ $s->id }}" @selected((int) old('subject_id') === $s->id)>{{ $s->label() }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="body">{{ __('Details') }} <span class="req">*</span></label>
            <textarea class="textarea cm-textarea" id="body" name="body" rows="8" required minlength="20" maxlength="5000" placeholder="{{ __('Write the full question. For an MCQ, include all the options and the answer you chose.') }}">{{ old('body') }}</textarea>
        </div>
        <div class="field">
            <label for="image">{{ __('Photo (optional)') }}</label>
            <input type="file" class="input" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="hint">{{ __('JPG, PNG or WebP, up to 4 MB.') }}</div>
        </div>
        <div class="cm-form-foot">
            <button class="btn btn-primary">{!! icon('send') !!} {{ __('Post question') }}</button>
            <a href="{{ route('forum.index') }}" class="btn btn-outline">{{ __('Cancel') }}</a>
        </div>
    </form>
    <aside class="cm-forum-side">
        <div class="cm-card">
            <h2 class="cm-h3">{{ __('Good questions get answers') }}</h2>
            <ul class="cm-rules">
                <li>{{ __('Search first. Your doubt may already have an answer.') }}</li>
                <li>{{ __('Write the full question, with the options if it is an MCQ.') }}</li>
                <li>{{ __('Say what you think the answer is and why.') }}</li>
                <li>{{ __('Do not post leaked exam papers or phone numbers.') }}</li>
            </ul>
        </div>
    </aside>
</div>
</div></section>
@endsection
