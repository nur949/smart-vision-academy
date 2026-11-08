@extends('layouts.student')
@section('title', __('My favourites'))
@push('head')<link rel="stylesheet" href="{{ asset('assets/site/mod-account.css') }}?v={{ filemtime(public_path('assets/site/mod-account.css')) }}">@endpush

@section('dash')
<div class="ld-head">
    <div>
        <small>{{ __(':n saved items', ['n' => num($total)]) }}</small>
        <h1>{{ __('My favourites') }}</h1>
    </div>
    @if ($total && count($groups) > 1)
        <nav class="ac-jump" aria-label="{{ __('Jump to') }}">
            @foreach ($groups as $type => $g)<a href="#fav-{{ $type }}">{{ __($g['heading']) }} <b>{{ num($g['items']->count()) }}</b></a>@endforeach
        </nav>
    @endif
</div>

@forelse ($groups as $type => $g)
    <section class="lc-block" id="fav-{{ $type }}">
        <div class="lc-block-head"><h2>{!! icon($g['icon']) !!} {{ __($g['heading']) }}</h2><span class="ac-count">{{ num($g['items']->count()) }}</span></div>
        <ul class="ac-favs">
            @foreach ($g['items'] as $f)
                <li>
                    <a href="{{ $f['url'] }}" class="ac-fav-main">
                        @if ($f['image'])<img src="{{ media($f['image']) }}" alt="" loading="lazy" class="ac-fav-img">@else<span class="ac-fav-img ac-fav-ico">{!! icon($g['icon']) !!}</span>@endif
                        <span class="ac-fav-text"><strong>{{ $f['title'] }}</strong><small>{{ __('Added :date', ['date' => local_date($f['added'], 'd M Y')]) }}</small></span>
                    </a>
                    <form method="POST" action="{{ route('student.favourites.destroy', $f['id']) }}">@csrf @method('DELETE')
                        <button class="ac-icon-btn" aria-label="{{ __('Remove :title from favourites', ['title' => $f['title']]) }}" title="{{ __('Remove') }}">{!! icon('trash') !!}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="lc-block ll-soon">{!! icon('heart') !!}<h3>{{ __('No favourites yet') }}</h3><p>{{ __('Tap the heart on a course, book, question paper, free resource or post to keep it here.') }}</p>
        <div class="ac-empty-links">
            <a href="{{ route('courses.index') }}" class="tbtn tbtn-red">{{ __('Browse courses') }}</a>
            <a href="{{ route('qb.papers') }}" class="tbtn tbtn-ghostdark">{{ __('Question bank papers') }}</a>
        </div>
    </div>
@endforelse
@endsection
