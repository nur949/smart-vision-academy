@extends('layouts.site')
@section('body_class', 'pg-courses')
@section('title', __('Course fees'))
@section('description', __('Fees, discounts and admission deadlines for every Smart Vision Academy course.'))

@section('content')
<section class="fees-page">
    <div class="container fees-wrap">
        <div class="fees-banner">
            @if ($img = setting('about_image'))<img src="{{ media($img) }}" alt="" aria-hidden="true">@endif
            <div><h1>{{ __('Course Fees') }}</h1><p>{{ __('Fees, discounts and admission deadlines for every course on one page.') }}</p></div>
        </div>

        <nav class="fees-tabs" aria-label="{{ __('Fee categories') }}">
            @foreach ($groups as $g)<a href="#fee-{{ $g->slug }}">{{ $g->name }}</a>@endforeach
        </nav>

        @foreach ($groups as $g)
            <div class="fees-group" id="fee-{{ $g->slug }}">
                <div class="fees-head">
                    <h2>{{ $g->name }}</h2>
                    <a href="{{ route('courses.index', ['category' => $g->slug]) }}" class="btn-enroll">{{ __('View courses') }}</a>
                </div>
                @foreach ($g->feeCourses as $c)
                    <a href="{{ $c->url() }}" class="fee-row">
                        <div class="info">
                            <h3>{{ $c->label() }}</h3>
                            <p>{{ collect([$c->duration ? __(':d course', ['d' => local_duration($c->duration)]) : null, $c->class_count ? __(':count classes', ['count' => num($c->class_count)]) : null, $c->exam_count ? __(':n exams included', ['n' => num($c->exam_count)]) : null])->filter()->join(', ') }}</p>
                        </div>
                        <div class="fee">
                            <span class="mode">{!! icon($c->mode === 'offline' ? 'building' : 'video') !!} {{ __(':mode fee', ['mode' => __(\App\Models\Taxonomy::COURSE_MODES[$c->mode] ?? 'Online')]) }}</span>
                            @if ($c->hasDiscount())
                                <span class="was"><del>{{ number_format($c->fee) }}</del> <b>{{ __(':p% off', ['p' => num(round((1 - $c->price() / max(1, $c->fee)) * 100))]) }}</b></span>
                            @endif
                            <strong>{{ $c->isFree() ? __('Free') : money($c->price()) }}</strong>
                            @if ($c->deadline)<small>{{ __('Apply by :d', ['d' => local_date($c->deadline)]) }}</small>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endforeach
        <p class="fees-note">{!! icon('shield-check') !!} {{ __('Pay by bKash, Nagad, Rocket or bank. Your classes open once the payment is verified.') }}</p>
    </div>
</section>
@endsection
