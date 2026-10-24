@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Frequently asked questions'))

@section('content')
<section class="tl-head">
    <div class="container">
        <nav class="tl-crumbs" aria-label="{{ __('Breadcrumb') }}"><a href="{{ route('home') }}">{{ __('Home') }}</a> {!! icon('chevron-right') !!} <span>{{ __('FAQ') }}</span></nav>
        <h1>{{ __('Frequently asked questions') }}<span class="hd-cur" aria-hidden="true">_</span></h1>
        <p>{{ __('Answers about admission, payment, classes, exams and book delivery.') }}</p>
    </div>
</section>
<section class="tsec">
    <div class="container container-sm">
        @forelse ($faqs as $group => $items)
            <h2 class="tfaq-h">{{ __(\App\Models\Faq::GROUPS[$group] ?? 'General') }}</h2>
            <div class="faq-list mb-3">@foreach ($items as $f)<details><summary>{{ $f->question }} {!! icon('plus') !!}</summary><div class="answer">{!! nl2br(e($f->answer)) !!}</div></details>@endforeach</div>
        @empty
            <div class="empty">{!! icon('help') !!}<h3>{{ __('No questions yet') }}</h3></div>
        @endforelse
        <div class="tfaq-cta">{{ __('Still have a question?') }} <a href="{{ route('contact') }}">{{ __('Contact us') }}</a></div>
    </div>
</section>
@endsection
