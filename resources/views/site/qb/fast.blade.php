@extends('layouts.site')
@section('title', __('Fast practice'))
@section('content')
<section class="pub-banner qb-banner"><div class="container"><nav class="tl-crumbs light"><a href="{{ route('qb.hub') }}">{{ __('Question Bank') }}</a>{!! icon('chevron-right') !!}<span>{{ __('Fast practice') }}</span></nav><h1>{{ __('Fast practice') }}</h1><p>{{ __('Pick a subject or topic and answer with instant feedback. No timer.') }}</p></div></section>
<section class="tl-body qb-body"><div class="container">
<div class="qb-cat-grid">
@forelse ($tree as $r)
<details class="qb-fast-sub"><summary><strong>{{ $r['subject']->label() }}</strong><span>{{ num($r['total']) }} {{ __('MCQ') }}</span></summary>
<a href="{{ route('qb.fast.run', ['subject' => $r['subject']->id]) }}" class="qb-fast-topic">{{ __('All :s', ['s' => $r['subject']->label()]) }} <b>{{ num($r['total']) }}</b></a>
@foreach ($r['topics'] as $topic => $n)<a href="{{ route('qb.fast.run', ['subject' => $r['subject']->id, 'topic' => $topic === __('General') ? '' : $topic]) }}" class="qb-fast-topic">{{ $topic }} <b>{{ num($n) }}</b></a>@endforeach
</details>
@empty<div class="ll-soon tp-empty">{!! icon('timer') !!}<h3>{{ __('No practice questions yet') }}</h3></div>@endforelse
</div>
</div></section>
@endsection
