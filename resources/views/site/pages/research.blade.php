@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('Research and consultancy'))
@section('description', __(setting('research_text', 'Research proposals, data collection and analysis, academic guidance and institutional consultancy for nursing and health.')))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Research and consultancy' => null], 'kicker' => __('Research and consultancy'), 'title' => setting('research_title', 'Research support from *proposal to publication*'), 'text' => setting('research_text', 'Proposal writing, data collection and analysis, academic guidance and consultancy for nursing institutions and health organisations.')])

<section class="page-body">
    <div class="container">
        <div class="feature-grid" data-reveal-stagger>
            @forelse ($services as $s)
                <div class="feature">
                    <span class="f-icon">{!! icon($s->icon ?: 'microscope') !!}</span>
                    <h3>{{ $s->title }}</h3>
                    <p>{{ $s->excerpt }}</p>
                    @if ($s->body)<details class="mt-1"><summary class="link-arrow" style="cursor:pointer">{{ __('Details') }}</summary><div class="prose small mt-1">{!! $s->body !!}</div></details>@endif
                </div>
            @empty
                <div class="empty" style="grid-column:1/-1">{{ __('Service details coming soon.') }}</div>
            @endforelse
        </div>
        <div class="split mt-4" style="align-items:start">
            <div>
                <span class="kicker">{{ __('Work with us') }}</span>
                <h2>{{ __('Tell us about your project') }}</h2>
                <p class="muted">{{ __('Students, faculty members and institutions can request a consultation. Share the topic, timeline and what help you need.') }}</p>
            </div>
            @include('site.pages.inquiry-form', ['department' => 'research', 'heading' => 'Request a consultation', 'subject' => __('Research / consultancy')])
        </div>
    </div>
</section>
@endsection
