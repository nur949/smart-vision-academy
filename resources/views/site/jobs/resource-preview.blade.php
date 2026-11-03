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
        @include('site.partials.pdf-viewer', ['src' => media($resource->pdf_file), 'download' => media($resource->pdf_file), 'title' => $resource->label()])
    </div>
</section>
@endsection
