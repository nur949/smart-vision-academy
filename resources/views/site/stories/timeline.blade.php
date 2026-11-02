@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Success year by year'))
@section('description', __('Top Smart Vision Academy students in each year since 2023.'))
@include('site.stories.partials.assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Success stories' => route('stories.index'), 'Year by year' => null], 'title' => 'Success year by year', 'text' => 'Our top students in each year since 2023.'])
<section class="page-body"><div class="container">
@include('site.stories.partials.subnav')
<ol class="st-timeline">
    @foreach ($years as $y)
        @php $row = $byYear[$y] ?? null; @endphp
        <li class="st-year {{ $row ? '' : 'is-empty' }}">
            <div class="st-year-head">
                <h2>{{ num($y) }}</h2>
                @if ($row)<a href="{{ route('stories.success', ['year' => $y]) }}">{{ __('All :count students', ['count' => num($row['count'])]) }} {!! icon('arrow-right') !!}</a>@endif
            </div>
            @if ($row)
                <ul class="st-top">
                    @foreach ($row['top'] as $e)
                        <li>
                            @if ($e->photo && ! $e->isAnonymous())<img src="{{ media($e->photo) }}" alt="" loading="lazy" width="56" height="56">@else<span class="st-av" aria-hidden="true">{{ $e->isAnonymous() ? 'SV' : initials($e->name) }}</span>@endif
                            <span>
                                <strong>{{ $e->displayName() }}</strong>
                                <small>{{ $e->merit_position ? __('Merit :n', ['n' => num($e->merit_position)]).', ' : '' }}{{ __($e->examLabel()) }}</small>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="st-muted">{{ __('Results for this year are not added yet.') }}</p>
            @endif
        </li>
    @endforeach
</ol>
<aside class="st-cta">
    <div><h2>{{ __('Your year is missing you') }}</h2><p>{{ __('Add your result and it will show here after the Academy checks it.') }}</p></div>
    <a href="{{ route('stories.share') }}" class="btn btn-primary">{{ __('Share your result') }}</a>
</aside>
</div></section>
@endsection
