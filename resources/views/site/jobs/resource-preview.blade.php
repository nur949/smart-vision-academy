@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', $resource->label())
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.jobs._nav')
<section class="page-body">
    <div class="container">
        <div class="jb-preview-bar">
            <a href="{{ route('jobs.resources', ['group' => $resource->group]) }}" class="btn btn-outline btn-sm">{!! icon('arrow-left') !!} {{ __('All resources') }}</a>
            <h1>{{ $resource->label() }}</h1>
            <div class="jb-res-actions">
                @if ($resource->word_file)<a href="{{ media($resource->word_file) }}" class="btn btn-primary btn-sm" download>{!! icon('download') !!} {{ __('Word (editable)') }}</a>@endif
                <a href="{{ media($resource->pdf_file) }}" class="btn btn-outline btn-sm" download>{!! icon('download') !!} PDF</a>
            </div>
        </div>
        <iframe class="jb-pdf" src="{{ media($resource->pdf_file) }}#view=FitH" title="{{ $resource->label() }}"></iframe>
        <p class="jb-muted small">{{ __('If the preview does not open on your phone, download the PDF.') }}</p>
    </div>
</section>
@endsection
