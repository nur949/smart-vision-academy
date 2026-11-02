@extends('layouts.site')
@section('body_class', 'pg-info')
@section('title', __('3D anatomy models for nursing students'))
@section('description', __('Rotate and zoom free 3D models of the heart, skeleton, brain, lungs and other organs to revise anatomy for nursing exams.'))
@include('site.toolstudy._assets')
@section('content')
@include('site.partials.page-hero', ['crumbs' => ['Study tools' => route('tools.study'), '3D anatomy' => null], 'title' => '3D *anatomy*', 'text' => 'Drag to turn a model, pinch or scroll to zoom. Best on Wi-Fi: each model is a few megabytes.'])
<section class="page-body"><div class="container">
    @if (count($systems) > 1)
        <div class="blog-bar">
            <a href="{{ route('tools.study.anatomy') }}" class="{{ $system ? '' : 'active' }}">{{ __('All') }}</a>
            @foreach (\App\Models\AnatomyModel::SYSTEMS as $key => $label)
                @if (in_array($key, $systems, true))<a href="{{ route('tools.study.anatomy', ['system' => $key]) }}" class="{{ $system === $key ? 'active' : '' }}">{{ __($label) }}</a>@endif
            @endforeach
        </div>
    @endif

    @php $shown = $models->filter(fn ($m) => $m->embedSrc()); @endphp
    @if ($shown->count())
        <div class="ts-models">
            @foreach ($shown as $m)
                <article class="ts-model" data-ts-model>
                    <div class="ts-model-media" data-media>
                        @if ($m->thumbnail)<img src="{{ media($m->thumbnail) }}" alt="" loading="lazy" width="800" height="500">@else<span class="ts-model-ph">{!! icon('scan') !!}</span>@endif
                        <button type="button" class="btn btn-primary ts-model-open" data-embed="{{ $m->embedSrc() }}" data-title="{{ $m->label() }}">{!! icon('play') !!} {{ __('Open 3D model') }}</button>
                    </div>
                    <div class="ts-model-body">
                        <h2>{{ $m->label() }}</h2>
                        @if ($m->systemLabel())<small>{{ __($m->systemLabel()) }}</small>@endif
                    </div>
                </article>
            @endforeach
        </div>
        <p class="ts-hint">{{ __('Models are hosted on Sketchfab and made by their authors.') }}</p>
    @else
        <div class="empty">
            {!! icon('scan') !!}
            <h3>{{ __('3D models are being added') }}</h3>
            <p>{{ __('Until then, revise with the anatomy flashcards.') }}</p>
            <a href="{{ route('tools.study.flashcards') }}" class="btn btn-outline">{{ __('Open flashcards') }}</a>
        </div>
    @endif
</div></section>
@endsection
