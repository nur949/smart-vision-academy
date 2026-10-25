@extends('layouts.site')
@section('title', __('Subjects'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Subjects') }}</span></nav><h1>{{ __('By subject') }}</h1><p>{{ __('A repeated question is listed once and shows every exam it appeared in.') }}</p></div></section>
<section class="tl-body qb-body"><div class="container">
@forelse ($grouped as $group)
    <div class="qb-group qb-subj-group">
        <h2>{{ $group['title'] }}</h2>
        <div class="qb-cat-grid">
            @foreach ($group['items'] as $r)
                <a href="{{ route('qb.subject', $r['subject']->id) }}" class="qb-cat"><strong>{{ $r['subject']->label() }}</strong><small>{{ num($r['mcq']) }} {{ __('MCQ') }}@if ($r['written']) · {{ num($r['written']) }} {{ __('written') }}@endif</small></a>
            @endforeach
        </div>
    </div>
@empty
    <div class="ll-soon tp-empty">{!! icon('book-open') !!}<h3>{{ __('No subjects yet') }}</h3></div>
@endforelse
</div></section>
@endsection
