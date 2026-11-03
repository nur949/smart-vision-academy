@extends('layouts.site')
@section('body_class', 'pg-info pg-jobs')
@section('title', __('CV & Application Resources'))
@section('description', __('Free CV templates for nurses and midwives in Bangladesh and abroad, cover letters, application emails, checklists and useful job websites.'))

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Jobs & Recruitment' => route('jobs.index'), 'CV & Application Resources' => null], 'title' => 'CV & *application resources*', 'text' => 'Our own templates with sample placeholders, and links to trusted outside resources.'])
@include('site.jobs._nav')

<section class="page-body">
    <div class="container">
        <nav class="blog-bar" aria-label="{{ __('Resource groups') }}">
            <a href="{{ route('jobs.resources') }}" class="{{ $group ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach ($groups as $k => $l)<a href="{{ route('jobs.resources', ['group' => $k]) }}" class="{{ $group === $k ? 'active' : '' }}">{{ __($l) }}</a>@endforeach
        </nav>

        <div class="jb-res-grid">
            @forelse ($items as $r)
                <article class="jb-res">
                    @if (! $r->isExternal())
                        <div class="jb-res-thumb">
                            @if ($r->preview_image)<img src="{{ media($r->preview_image) }}" alt="" loading="lazy" width="300" height="400">@else<span class="jb-res-paper" aria-hidden="true"><b>{{ __('YOUR NAME') }}</b><i></i><i></i><i></i><i></i><i></i></span>@endif
                        </div>
                    @endif
                    <div class="jb-res-body">
                        <span class="jb-cat">{{ __(\App\Models\CvResource::GROUPS[$r->group] ?? $r->group) }}</span>
                        <h3>{{ $r->label() }}</h3>
                        @if ($r->description)<p>{{ __($r->description) }}</p>@endif
                        <dl class="jb-res-facts">
                            @if ($r->intended_use)<div><dt>{{ __('Use it for') }}</dt><dd>{{ __($r->intended_use) }}</dd></div>@endif
                            @if ($r->language)<div><dt>{{ __('Language') }}</dt><dd>{{ __($r->language) }}</dd></div>@endif
                            @if ($r->layout_note)<div><dt>{{ __('Layout') }}</dt><dd>{{ __($r->layout_note) }}</dd></div>@endif
                            @if ($r->isExternal() && $r->cost)<div><dt>{{ __('Cost') }}</dt><dd>{{ __(\App\Models\CvResource::COSTS[$r->cost] ?? $r->cost) }}@if ($r->last_checked_on) <small>({{ __('checked :d', ['d' => local_date($r->last_checked_on)]) }})</small>@endif</dd></div>@endif
                        </dl>
                        @if ($r->instructions)
                            <details class="jb-res-how"><summary>{{ __('How to complete it') }}</summary><p class="jb-pre">{{ __($r->instructions) }}</p></details>
                        @endif
                        <div class="jb-res-actions">
                            @if ($r->pdf_file)<a href="{{ route('jobs.resources.preview', $r->slug) }}" class="btn btn-primary btn-sm">{!! icon('eye') !!} {{ __('Preview') }}</a>@endif
                            @if ($r->word_file)<a href="{{ media($r->word_file) }}" class="btn btn-outline btn-sm" download>{!! icon('download') !!} {{ __('Word (editable)') }}</a>@endif
                            @if ($r->pdf_file)<a href="{{ media($r->pdf_file) }}" class="btn btn-outline btn-sm" download>{!! icon('download') !!} PDF</a>@endif
                            @if ($r->external_url)<a href="{{ $r->external_url }}" class="btn btn-outline btn-sm" target="_blank" rel="noopener noreferrer">{{ __('Open website') }} {!! icon('arrow-up-right') !!}</a>@endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="empty">{!! icon('file-text') !!}<h3>{{ __('No resources in this group yet') }}</h3></div>
            @endforelse
        </div>

        <div class="jb-res-help">
            <p>{{ __('Choose a template that matches what the employer or country asks for. No template is accepted everywhere, and a simple layout helps but does not guarantee that an applicant tracking system will read it.') }}</p>
            <div class="jb-res-links">
                @if (Route::has('research'))<a href="{{ route('research') }}">{!! icon('user-check') !!} {{ __('Get your CV reviewed by our career team') }}</a>@endif
                @if (Route::has('forum.index'))<a href="{{ route('forum.index') }}">{!! icon('message') !!} {{ __('Ask about applications in the forum') }}</a>@endif
                <a href="{{ route('qb.hub') }}">{!! icon('clipboard') !!} {{ __('Practise recruitment exam questions') }}</a>
            </div>
        </div>
    </div>
</section>
@endsection
