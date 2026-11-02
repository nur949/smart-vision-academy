@extends('layouts.student')
@section('title', __('My courses'))

@section('dash')
<div class="dash-head"><h1>{{ __('My courses') }}</h1></div>
@forelse ($enrollments as $e)
    <div class="my-course">
        <div class="course-media">
            @if ($e->course->thumbnail)<img src="{{ media($e->course->thumbnail) }}" alt="">@else<div class="course-art" style="--c: {{ $e->course->category?->color ?? '#14b8a6' }}">{!! icon('graduation', 'icon art-icon') !!}</div>@endif
        </div>
        <div>
            <div class="chips"><span class="tag {{ $e->grantsAccess() ? 'tag-green' : ($e->isEditable() ? 'tag-orange' : 'tag-red') }}">{{ __($e->statusLabel()) }}</span><code class="small">{{ $e->enrollment_no }}</code></div>
            <h3 class="mt-1">{{ $e->course->label() }}</h3>
            <div class="small muted">{{ $e->batch?->name ?? __('Batch to be assigned') }} @if ($e->access_ends_at) · {{ __('Access until :date', ['date' => local_date($e->access_ends_at)]) }} @endif</div>
            @if ($e->grantsAccess())@php $p = $e->progress(); @endphp<div class="progress"><span style="width:{{ $p }}%"></span></div><div class="small muted">{{ __(':p% complete', ['p' => num($p)]) }}</div>@endif
        </div>
        <div>
            @if ($e->grantsAccess())
                <a href="{{ route('student.courses.show', $e) }}" class="btn btn-primary">{!! icon('play-circle') !!} {{ __('Open') }}</a>
            @elseif ($e->isEditable())
                <a href="{{ route('student.enrollments.edit', $e) }}" class="btn btn-outline">{{ __('Application') }}</a>
            @else
                <a href="{{ $e->course->url() }}" class="btn btn-outline">{{ __('Course page') }}</a>
            @endif
        </div>
    </div>
@empty
    <div class="empty">{!! icon('graduation') !!}<h3>{{ __('You have not joined a course yet') }}</h3><a href="{{ route('courses.index') }}" class="btn btn-primary">{{ __('Browse courses') }}</a></div>
@endforelse
@endsection
