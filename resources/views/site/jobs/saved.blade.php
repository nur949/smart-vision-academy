@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('Saved Jobs'))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), 'Saved Jobs' => null], 'title' => 'Saved *jobs*', 'text' => 'Jobs you saved, with their deadlines. Closed listings stay here for your records.'])
@include('site.jobs._nav')

<section class="page-body">
    <div class="container">
        @if ($upcoming->isNotEmpty())
            <div class="jb-upcoming" role="status">
                <strong>{!! icon('clock') !!} {{ __('Closing soon') }}</strong>
                @foreach ($upcoming as $s)<a href="{{ $s->job->url() }}">{{ $s->job->label() }} <em>{{ $s->job->daysLeft() === 0 ? __('Closes today') : __(':n days left', ['n' => num($s->job->daysLeft())]) }}</em></a>@endforeach
            </div>
        @endif

        @forelse ($saves as $s)
            @include('site.jobs._card', ['job' => $s->job, 'savedIds' => [$s->job->id]])
        @empty
            <div class="empty">{!! icon('heart') !!}<h3>{{ __('No saved jobs yet') }}</h3><p>{{ __('Press Save on any job to keep it here and track your application.') }} <a href="{{ route('jobs.index') }}">{{ __('Find jobs') }}</a></p></div>
        @endforelse

        @if ($saves->isNotEmpty())<p class="jb-note"><a href="{{ route('jobs.tracker') }}" class="btn btn-primary">{{ __('Update my application records') }} {!! icon('arrow-right') !!}</a></p>@endif
    </div>
</section>
@endsection
