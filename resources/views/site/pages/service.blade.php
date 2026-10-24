@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', $service->title)
@section('description', $service->excerpt)

@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Career and Research' => route('career'), $service->title => null], 'title' => $service->title, 'text' => $service->excerpt])

<section class="page-body">
    <div class="container detail-layout">
        <article>
            @if ($service->body)<div class="sv-block"><h2>{{ __('Overview') }}</h2><div class="prose">{!! $service->body !!}</div></div>@endif
            @if ($service->audience)<div class="sv-block sv-tint-a"><h2>{{ __('Who it is for') }}</h2><p>{{ $service->audience }}</p></div>@endif
            @if ($service->support)
                <div class="sv-block"><h2>{{ __('Support offered') }}</h2><ul class="include-list">@foreach ($service->support as $item)<li>{!! icon('check-circle') !!} {{ $item }}</li>@endforeach</ul></div>
            @endif
            @if ($service->process)
                <div class="sv-block sv-tint-b"><h2>{{ __('How it works') }}</h2><ol class="sv-steps">@foreach ($service->process as $i => $step)<li><b>{{ num($i + 1) }}</b><span>{{ $step }}</span></li>@endforeach</ol></div>
            @endif
            @if ($service->mentor_name)
                <div class="sv-block sv-mentor">
                    @if ($service->mentor_photo)<img src="{{ media($service->mentor_photo) }}" alt="{{ $service->mentor_name }}" loading="lazy">@else<span class="sv-ic">{!! icon('user') !!}</span>@endif
                    <div><h2>{{ $service->mentor_name }}</h2>@if ($service->mentor_role)<p class="muted">{{ $service->mentor_role }}</p>@endif @if ($service->mentor_bio)<p>{{ $service->mentor_bio }}</p>@endif</div>
                </div>
            @endif
            @if ($service->fees_note)<div class="sv-block sv-tint-c"><h2>{{ __('Fees and arrangements') }}</h2><p>{{ $service->fees_note }}</p></div>@endif
            @if ($service->faqs)
                <div class="sv-block"><h2>{{ __('Questions') }}</h2>@foreach ($service->faqs as $f)<details class="sv-faq"><summary>{{ $f['label'] ?? '' }}</summary><p>{{ $f['value'] ?? '' }}</p></details>@endforeach</div>
            @endif
            <p class="small muted">{{ __('Support is advisory, teaching and review based. We do not promise admission, employment or publication.') }}</p>

            <div id="enquiry" class="mt-3">
                @include('site.pages.inquiry-form', ['department' => $service->group === 'research' ? 'research' : 'career', 'heading' => 'Request guidance', 'subject' => $service->title, 'serviceId' => $service->id, 'detailed' => true])
            </div>
        </article>
        <aside>
            <div class="summary-card">
                <h3>{{ $service->title }}</h3>
                <p class="small muted">{{ __($service->groupLabel()) }}</p>
                <a href="#enquiry" class="btn btn-accent btn-block">{{ __('Request guidance') }}</a>
                <a href="{{ route('career') }}" class="btn btn-outline btn-block mt-2">{{ __('All services and guides') }}</a>
            </div>
            @foreach ($articles as $a)
                <a href="{{ route('career.show', $a->slug) }}" class="res-card mt-2"><span class="res-icon">{!! icon('file-text') !!}</span><span><span class="tag tag-teal">{{ __($a->typeLabel()) }}</span><h3>{{ $a->title }}</h3></span></a>
            @endforeach
            @foreach ($others as $o)
                <a href="{{ $o->url() }}" class="res-card mt-2"><span class="res-icon">{!! icon($o->icon ?: 'compass') !!}</span><span><h3>{{ $o->title }}</h3></span></a>
            @endforeach
        </aside>
    </div>
</section>
@endsection
