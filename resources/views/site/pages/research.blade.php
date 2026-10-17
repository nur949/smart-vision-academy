@extends('layouts.site')
@section('title', 'Research and consultancy')
@section('description', setting('research_text', 'Research proposals, data collection and analysis, academic guidance and institutional consultancy for nursing and health.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Research and consultancy' => null], 'kicker' => 'Research and consultancy', 'title' => setting('research_title', 'Research support from *proposal to publication*'), 'text' => setting('research_text', 'Proposal writing, data collection and analysis, academic guidance and consultancy for nursing institutions and health organisations.')])

<section class="page-body">
    <div class="container">
        <div class="feature-grid" data-reveal-stagger>
            @forelse ($services as $s)
                <div class="feature">
                    <span class="f-icon">{!! icon($s->icon ?: 'microscope') !!}</span>
                    <h3>{{ $s->title }}</h3>
                    <p>{{ $s->excerpt }}</p>
                    @if ($s->body)<details class="mt-1"><summary class="link-arrow" style="cursor:pointer">Details</summary><div class="prose small mt-1">{!! $s->body !!}</div></details>@endif
                </div>
            @empty
                <div class="empty" style="grid-column:1/-1">Service details coming soon.</div>
            @endforelse
        </div>
        <div class="split mt-4" style="align-items:start">
            <div>
                <span class="kicker">Work with us</span>
                <h2>Tell us about your project</h2>
                <p class="muted">Students, faculty members and institutions can request a consultation. Share the topic, timeline and what help you need.</p>
            </div>
            @include('site.pages.inquiry-form', ['department' => 'research', 'heading' => 'Request a consultation', 'subject' => 'Research / consultancy'])
        </div>
    </div>
</section>
@endsection
