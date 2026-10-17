@extends('layouts.site')
@section('title', 'Course fees')
@section('description', 'Fees, discounts and admission deadlines for every Smart Vision Academy course.')

@section('content')
<section class="fees-page">
    <div class="container fees-wrap">
        <div class="fees-banner">
            @if ($img = setting('about_image'))<img src="{{ media($img) }}" alt="" aria-hidden="true">@endif
            <div><h1>Course Fees</h1><p>Fees, discounts and admission deadlines for every course on one page.</p></div>
        </div>

        <nav class="fees-tabs" aria-label="Fee categories">
            @foreach ($groups as $g)<a href="#fee-{{ $g->slug }}">{{ $g->name }}</a>@endforeach
        </nav>

        @foreach ($groups as $g)
            <div class="fees-group" id="fee-{{ $g->slug }}">
                <div class="fees-head">
                    <h2>{{ $g->name }}</h2>
                    <a href="{{ route('courses.index', ['category' => $g->slug]) }}" class="btn-enroll">View courses</a>
                </div>
                @foreach ($g->feeCourses as $c)
                    <a href="{{ $c->url() }}" class="fee-row">
                        <div class="info">
                            <h3>{{ $c->title }}</h3>
                            <p>{{ collect([$c->duration ? $c->duration.' course' : null, $c->class_count ? $c->class_count.' classes' : null, $c->exam_count ? $c->exam_count.' exams included' : null])->filter()->join(', ') }}</p>
                        </div>
                        <div class="fee">
                            <span class="mode">{!! icon($c->mode === 'offline' ? 'building' : 'video') !!} {{ \App\Models\Taxonomy::COURSE_MODES[$c->mode] ?? 'Online' }} fee</span>
                            @if ($c->hasDiscount())
                                <span class="was"><del>{{ number_format($c->fee) }}</del> <b>{{ round((1 - $c->price() / max(1, $c->fee)) * 100) }}% off</b></span>
                            @endif
                            <strong>{{ $c->isFree() ? 'Free' : money($c->price()) }}</strong>
                            @if ($c->deadline)<small>Apply by {{ dhaka_date($c->deadline) }}</small>@endif
                        </div>
                    </a>
                @endforeach
            </div>
        @endforeach
        <p class="fees-note">{!! icon('shield-check') !!} Pay by bKash, Nagad, Rocket or bank. Your classes open once the payment is verified.</p>
    </div>
</section>
@endsection
