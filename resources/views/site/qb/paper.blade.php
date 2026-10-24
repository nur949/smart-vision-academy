@extends('layouts.site')
@section('title', $paper->label())
@section('description', \Illuminate\Support\Str::limit($paper->source_note ?: $paper->label(), 160))
@push('robots')<meta name="robots" content="noindex">@endpush

@section('content')
<section class="qb-paper-hero">
    <div class="container">
        <nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<a href="{{ route('qb.papers') }}">{{ __('Papers') }}</a>{!! icon('chevron-right') !!}<span>{{ $paper->label() }}</span></nav>
        <h1>{{ $paper->label() }}</h1>
        <div class="qb-paper-meta">
            @if ($paper->institution)<span>{!! icon('building') !!} {{ $paper->institution->label() }}</span>@endif
            @foreach ($paper->posts as $p)<span>{!! icon('briefcase') !!} {{ $p->label() }}</span>@endforeach
            @if ($paper->exam_date)<span>{!! icon('calendar') !!} {{ local_date($paper->exam_date, 'd M Y') }}</span>@elseif ($paper->year)<span>{!! icon('calendar') !!} {{ num($paper->year) }}</span>@endif
            @if ($paper->session)<span>{!! icon('clock') !!} {{ $paper->session }}</span>@endif
            <span class="qb-origin qb-origin-{{ $paper->origin }}">{{ __($paper->originLabel()) }}</span>
        </div>
        <div class="qb-paper-stats">
            <div><b>{{ num($paper->questions_count ?? $paper->questions->count()) }}</b><small>{{ __('questions') }}</small></div>
            <div><b>{{ __($paper->typeLabel()) }}</b><small>{{ __('paper type') }}</small></div>
            @if ($paper->original_marks)<div><b>{{ num((float) $paper->original_marks) }}</b><small>{{ __('original marks') }}</small></div>@endif
            @if ($paper->original_minutes)<div><b>{{ num($paper->original_minutes) }}</b><small>{{ __('minutes') }}</small></div>@endif
        </div>
    </div>
</section>

<section class="tl-body qb-body">
    <div class="container qb-paper-grid">
        <div class="qb-paper-main">
            @if ($paper->source_note)<div class="qb-sourcebar">{!! icon('info') !!} {{ $paper->source_note }}</div>@endif

            <div class="qb-paper-actions">
                @if ($canRun)
                    <form method="POST" action="{{ route('qb.paper.start', $paper->slug) }}" class="qb-run">@csrf<button class="tbtn tbtn-red">{!! icon('timer') !!} {{ __('Start exam') }}</button></form>
                    <span class="qb-run-note">{{ __('Timed, original :n minutes. Custom practice is separate.', ['n' => num($paper->original_minutes ?: 0)]) }}</span>
                @endif
                @if ($paper->hasSource())<a href="{{ route('qb.paper.source', $paper->slug) }}" target="_blank" rel="noopener" class="tbtn tbtn-ghostdark">{!! icon('eye') !!} {{ __('Preview source') }}</a>@endif
                @if ($paper->canDownload())<a href="{{ route('qb.paper.source', [$paper->slug, 'download' => 1]) }}" class="tbtn tbtn-ghostdark">{!! icon('download') !!} {{ __('Download PDF') }}</a>@endif
            </div>

            <div class="qb-readbar" data-qb-read>
                <div class="qb-tabs">
                    <button type="button" class="active" data-filter="all">{{ __('All') }}</button>
                    @auth<button type="button" data-filter="unread">{{ __('Unread') }}</button><button type="button" data-filter="read">{{ __('Read') }}</button>@endauth
                </div>
                <label class="qb-allans"><input type="checkbox" data-show-all> <span>{{ __('Show all answers') }}</span></label>
            </div>

            @foreach ($sections as $section => $items)
                @if ($sections->count() > 1)<h2 class="qb-section">{{ $section }} <small>{{ num($items->count()) }}</small></h2>@endif
                @foreach ($items as $question)
                    @include('site.qb.partials.question', ['question' => $question])
                @endforeach
            @endforeach
        </div>

        <aside class="qb-paper-side">
            @if ($paper->hasSource())
                <div class="qb-side-card">
                    <h3>{{ __('Original paper') }}</h3>
                    <div class="qb-pdfwrap"><iframe src="{{ route('qb.paper.source', $paper->slug) }}#toolbar={{ $paper->canDownload() ? 1 : 0 }}&navpanes=0" title="{{ __('Source paper') }}"></iframe></div>
                </div>
            @endif
            @if ($related->isNotEmpty())
                <div class="qb-side-card">
                    <h3>{{ __('Related papers') }}</h3>
                    @foreach ($related as $r)
                        <a href="{{ $r->url() }}" class="qb-related"><strong>{{ $r->label() }}</strong><small>{{ $r->institution?->label() }}@if ($r->year) · {{ num($r->year) }}@endif · {{ num($r->questions_count) }} {{ __('questions') }}</small></a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</section>

@include('site.qb.partials.report-modal')
@endsection

@push('scripts')<script nonce="{{ $cspNonce ?? '' }}" src="{{ asset('assets/site/qb.js') }}?v={{ @filemtime(public_path('assets/site/qb.js')) }}"></script>@endpush
